<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use App\Helpers\SettingsHelper;
use App\Services\AttendanceService;
use App\Services\TelegramService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends BaseApiController
{
    public function __construct(
        private AttendanceService $attendance,
        private TelegramService   $telegram,
    ) {}

    // GET /api/me/home
    public function home(Request $request)
    {
        $uid   = $request->user()->id;
        $today = D::today();
        $cfg   = SettingsHelper::get();

        $shift = $this->attendance->openShift($uid);
        $exit  = $this->attendance->openExit($uid);

        // Today's rows, plus the open shift if it started on a previous day
        // (overnight shift still running after midnight).
        $todayRows = DB::table('attendance')
            ->where('user_id', $uid)
            ->where(function ($q) use ($today) {
                $q->where('day', $today)->orWhereNull('check_out');
            })
            ->get(['id', 'check_in', 'check_out'])
            ->toArray();

        $openTasks = DB::table('tasks as t')
            ->where(function ($q) use ($uid) {
                $q->where('t.user_id', $uid)
                  ->orWhereExists(function ($sub) use ($uid) {
                      $sub->select(DB::raw(1))
                          ->from('task_assignments as ta')
                          ->where('ta.user_id', $uid)
                          ->whereColumn('ta.task_id', 't.id');
                  });
            })
            ->whereIn('t.status', ['open', 'submitted'])
            ->count();

        // Use the open shift's own snapshot (it may belong to yesterday's schedule),
        // otherwise today's scheduled shift.
        if ($shift && $shift->shift_start && $shift->shift_end) {
            $shiftMs = $this->shiftDurationMs($shift->shift_start, $shift->shift_end);
        } else {
            $todayDow = (int) date('w', strtotime($today)); // 0=Sun … 6=Sat
            $empShift = DB::table('employee_shifts')
                ->where('user_id', $uid)
                ->where('day', $todayDow)
                ->first(['start_time', 'end_time']);

            $shiftMs = ($empShift && $empShift->start_time && $empShift->end_time)
                ? $this->shiftDurationMs($empShift->start_time, $empShift->end_time)
                : ($cfg['shift_hours'] ?? 8) * 3600000;
        }

        return response()->json([
            'today'      => $today,
            'open_shift' => $shift,
            'open_exit'  => $exit,
            'worked_ms'  => $this->attendance->workedMs($todayRows),
            'shift_ms'   => $shiftMs,
            'open_tasks' => $openTasks,
        ]);
    }

    // GET /api/me/attendance?month=YYYY-MM
    public function myAttendance(Request $request)
    {
        $uid   = $request->user()->id;
        $month = $request->query('month', D::monthOf());

        $rows = DB::table('attendance')
            ->where('user_id', $uid)
            ->where('day', 'like', "$month%")
            ->orderBy('day')
            ->get();

        $attIds = $rows->pluck('id')->all();
        $exits  = $attIds
            ? DB::table('exits')
                ->whereIn('attendance_id', $attIds)
                ->orderBy('out_at')
                ->get()
            : collect();

        return response()->json(['rows' => $rows, 'exits' => $exits]);
    }

    // POST /api/attendance/in
    public function checkIn(Request $request)
    {
        $uid = $request->user()->id;

        if ($this->attendance->openShift($uid)) {
            return response()->json(['error' => 'عندك وردية مفتوحة.'], 422);
        }

        $today = D::today();
        $snap  = $this->shiftSnapshot($uid, $today);
        $now   = D::now();

        $id = DB::table('attendance')->insertGetId([
            'user_id'     => $uid,
            'day'         => $today,
            'check_in'    => $now,
            'check_out'   => null,
            'note'        => '',
            'shift_start' => $snap['shift_start'],
            'shift_end'   => $snap['shift_end'],
        ]);

        $this->notifyTelegram('in', $request->user()->name, $now);

        return response()->json(['id' => $id, 'check_in' => $now]);
    }

    // POST /api/attendance/out
    public function checkOut(Request $request)
    {
        $uid   = $request->user()->id;
        $shift = $this->attendance->openShift($uid);

        if (!$shift) {
            return response()->json(['error' => 'ما في وردية مفتوحة.'], 422);
        }

        $now = D::now();
        DB::table('attendance')->where('id', $shift->id)->update([
            'check_out' => $now,
            'note'      => $this->str($request->note ?? ''),
        ]);

        $this->notifyTelegram('out', $request->user()->name, $now);

        return response()->json(['ok' => true, 'check_out' => $now]);
    }

    // POST /api/exits/out
    public function exitOut(Request $request)
    {
        $uid = $request->user()->id;

        if (!$this->attendance->openShift($uid)) {
            return response()->json(['error' => 'ما في وردية مفتوحة.'], 422);
        }
        if ($this->attendance->openExit($uid)) {
            return response()->json(['error' => 'عندك خروج مفتوح.'], 422);
        }

        $request->validate([
            'kind'   => 'required|in:personal,work',
            'reason' => 'required|string|min:3|max:500',
        ]);
        $shift = $this->attendance->openShift($uid);
        $now   = D::now();

        $kindLabel = $request->kind === 'work' ? 'مهمة عمل' : 'خروج شخصي';

        $id = DB::table('exits')->insertGetId([
            'user_id'       => $uid,
            'attendance_id' => $shift->id,
            'day'           => $shift->day, // the shift's day, even after midnight
            'kind'          => $request->kind,
            'reason'        => $this->str($request->reason ?? ''),
            'expected_min'  => $this->num($request->expected_min ?? 0),
            'out_at'        => $now,
            'back_at'       => null,
            'status'        => 'pending',
            'created_at'    => $now,
        ]);

        $this->notifyTelegram('exit_out', $request->user()->name, $now, $kindLabel);

        return response()->json(['id' => $id]);
    }

    // POST /api/exits/back
    public function exitBack(Request $request)
    {
        $uid  = $request->user()->id;
        $exit = $this->attendance->openExit($uid);

        if (!$exit) {
            return response()->json(['error' => 'ما في خروج مفتوح.'], 422);
        }

        $now = D::now();
        DB::table('exits')->where('id', $exit->id)->update(['back_at' => $now]);

        $this->notifyTelegram('exit_back', $request->user()->name, $now);

        return response()->json(['ok' => true]);
    }

    // GET /api/admin/attendance?day=&month=
    public function index(Request $request)
    {
        $this->requirePerm('attendance', 'view');
        $day   = $request->query('day',   D::today());
        $month = $request->query('month', D::monthOf());

        // Rows of the day, plus shifts that started the previous day and are
        // still open (overnight shifts running past midnight).
        $prevDay = D::addDays($day, -1);
        $today = DB::table('attendance as a')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->where(function ($q) use ($day, $prevDay) {
                $q->where('a.day', $day)
                  ->orWhere(function ($q2) use ($prevDay) {
                      $q2->where('a.day', $prevDay)->whereNull('a.check_out');
                  });
            })
            ->select('a.*', 'u.name', 'u.job_title', 'u.avatar')
            ->get();

        $monthly = DB::table('attendance as a')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->where('a.day', 'like', "$month%")
            ->where('u.active', 1)
            ->select('a.*', 'u.name')
            ->get();

        // Exits that happened during the day, plus every exit that belongs to a
        // listed attendance row (an overnight shift's exits can fall after midnight).
        $attIds = $today->pluck('id')->all();
        $exits = DB::table('exits as e')
            ->join('users as u', 'u.id', '=', 'e.user_id')
            ->where(function ($q) use ($day, $attIds) {
                $q->where(function ($q2) use ($day) {
                    $q2->where('e.out_at', '>=', D::gazaTime($day, '00:00'))
                       ->where('e.out_at', '<',  D::gazaTime(D::addDays($day, 1), '00:00'));
                });
                if ($attIds) $q->orWhereIn('e.attendance_id', $attIds);
            })
            ->select('e.*', 'u.name')
            ->get();

        $onLeaveIds = DB::table('leaves')
            ->where('status', 'approved')
            ->where('from_day', '<=', $day)
            ->where('to_day', '>=', $day)
            ->pluck('user_id');

        $absent = DB::table('users')
            ->where('active', 1)
            ->whereNotIn('id', $today->pluck('user_id'))
            ->whereNotIn('id', $onLeaveIds)
            ->select('id', 'name', 'job_title', 'avatar')
            ->get();

        return response()->json([
            'today'    => $today,
            'monthly'  => $monthly,
            'exits'    => $exits,
            'absent'   => $absent,
            'on_leave' => DB::table('users')->whereIn('id', $onLeaveIds)->select('id', 'name', 'job_title', 'avatar')->get(),
        ]);
    }

    // POST /api/admin/attendance
    public function storeAdmin(Request $request)
    {
        $this->requirePerm('attendance', 'add');
        $request->validate([
            'user_id'  => 'required|integer',
            'day'      => 'required|string',
            'check_in' => 'required|string',
        ]);

        $day  = $this->str($request->day);
        $uid  = (int) $request->user_id;
        $snap = $this->shiftSnapshot($uid, $day);
        $in   = D::gazaTime($day, $request->check_in);

        $id = DB::table('attendance')->insertGetId([
            'user_id'     => $uid,
            'day'         => $day,
            'check_in'    => $in,
            'check_out'   => $request->check_out ? $this->timeAfter($day, $request->check_out, $in) : null,
            'note'        => $this->str($request->note ?? ''),
            'edited'      => true,
            'shift_start' => $snap['shift_start'],
            'shift_end'   => $snap['shift_end'],
        ]);

        return response()->json(['id' => $id]);
    }

    // PUT /api/admin/attendance/:id
    public function updateAdmin(Request $request, int $id)
    {
        $this->requirePerm('attendance', 'edit');
        $row = DB::table('attendance')->where('id', $id)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);

        $data = [];
        if ($request->has('check_in') && $request->check_in) {
            $data['check_in'] = D::gazaTime($row->day, $request->check_in);
        }
        if ($request->has('check_out')) {
            // A check-out earlier than the check-in means it is on the next day.
            $in = $data['check_in'] ?? $row->check_in;
            $data['check_out'] = $request->check_out ? $this->timeAfter($row->day, $request->check_out, $in) : null;
        }
        if ($request->has('note')) {
            $data['note'] = $this->str($request->note ?? '');
        }

        if ($data) DB::table('attendance')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/attendance/:id
    public function destroyAdmin(int $id)
    {
        $this->requirePerm('attendance', 'delete');
        DB::table('exits')->where('attendance_id', $id)->delete();
        DB::table('attendance')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/exits
    public function storeExitAdmin(Request $request)
    {
        $this->requirePerm('attendance', 'add');
        $request->validate([
            'user_id'      => 'required|integer',
            'day'          => 'required|string',
            'kind'         => 'required|in:personal,work',
            'out_at'       => 'required|string',
            'back_at'      => 'nullable|string',
            'expected_min' => 'nullable|integer',
            'reason'       => 'required|string|min:3|max:500',
        ]);

        $day = $this->str($request->day);
        $att = DB::table('attendance')
            ->where('user_id', (int)$request->user_id)
            ->where('day', $day)
            ->first();

        if (!$att) {
            return response()->json(['error' => 'لا يوجد حضور لهذا الموظف في هذا اليوم.'], 422);
        }

        // Times earlier than the shift start / exit start fall on the next day.
        $outAt  = $this->timeAfter($day, $request->out_at, $att->check_in);
        $backAt = $request->back_at ? $this->timeAfter($day, $request->back_at, $outAt) : null;

        $id = DB::table('exits')->insertGetId([
            'user_id'       => (int)$request->user_id,
            'attendance_id' => $att->id,
            'day'           => $day,
            'kind'          => $request->kind,
            'reason'        => $this->str($request->reason ?? ''),
            'expected_min'  => $this->num($request->expected_min ?? 0),
            'out_at'        => $outAt,
            'back_at'       => $backAt,
            'status'        => 'approved',
            'created_at'    => D::now(),
        ]);

        return response()->json(['id' => $id]);
    }

    // POST /api/admin/exits/:id/decide
    public function decideExit(Request $request, int $id)
    {
        $this->requirePerm('attendance', 'edit');
        $exit = DB::table('exits')->where('id', $id)->first();
        if (!$exit) return response()->json(['error' => 'غير موجود.'], 404);

        DB::table('exits')->where('id', $id)->update([
            'status'     => (bool) ($request->approve ?? true) ? 'approved' : 'rejected',
            'admin_note' => $this->str($request->note ?? ''),
        ]);

        return response()->json(['ok' => true]);
    }

    // POST /api/admin/exits/:id/back
    public function exitBackAdmin(int $id)
    {
        $this->requirePerm('attendance', 'edit');
        DB::table('exits')->where('id', $id)->update(['back_at' => D::now()]);
        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/exits/:id
    public function destroyExit(int $id)
    {
        $this->requirePerm('attendance', 'delete');
        DB::table('exits')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    private function notifyTelegram(string $event, string $employeeName, int $timestampMs, string $extra = ''): void
    {
        $s      = DB::table('settings')->pluck('value', 'key');
        $token  = $s['telegram_bot_token']       ?? '';
        $chatId = $s['telegram_chat_id']         ?? '';
        if (!$token || !$chatId) return;
        if (($s['tg_attendance_enabled'] ?? '1') === '0') return;

        $time = Carbon::createFromTimestampMs($timestampMs)
            ->setTimezone('Asia/Gaza')
            ->format('H:i');

        $text = match ($event) {
            'in'       => "✅ حضور\n👤 {$employeeName}\n🕐 {$time}",
            'out'      => "🔴 انصراف\n👤 {$employeeName}\n🕐 {$time}",
            'exit_out' => "🚶 خروج مؤقت ({$extra})\n👤 {$employeeName}\n🕐 {$time}",
            'exit_back'=> "↩️ عودة\n👤 {$employeeName}\n🕐 {$time}",
            default    => '',
        };

        if ($text) $this->telegram->send($token, $chatId, $text);
    }

    // Timestamp (ms) of HH:MM on $day, moved to the next day when it would not
    // be after $afterMs. Supports overnight shifts (e.g. in 18:00, out 01:00).
    private function timeAfter(string $day, string $hhmm, int $afterMs): int
    {
        $ms = D::gazaTime($day, $hhmm);
        return $ms > $afterMs ? $ms : D::gazaTime(D::addDays($day, 1), $hhmm);
    }

    // Length of a scheduled shift in ms; end <= start means it ends the next day.
    private function shiftDurationMs(string $start, string $end): int
    {
        [$sh, $sm] = array_map('intval', explode(':', $start));
        [$eh, $em] = array_map('intval', explode(':', $end));
        $min = ($eh * 60 + $em) - ($sh * 60 + $sm);
        if ($min <= 0) $min += 24 * 60;
        return $min * 60000;
    }

    // Returns the employee's scheduled start/end times for the given day (Y-m-d).
    // day() uses PHP date('w'): 0=Sun … 6=Sat, matching employee_shifts.day.
    private function shiftSnapshot(int $userId, string $day): array
    {
        $dow   = (int) date('w', strtotime($day));
        $shift = DB::table('employee_shifts')
            ->where('user_id', $userId)
            ->where('day', $dow)
            ->first(['start_time', 'end_time']);
        return [
            'shift_start' => $shift?->start_time,
            'shift_end'   => $shift?->end_time,
        ];
    }
}
