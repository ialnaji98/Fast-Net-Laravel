<?php

namespace App\Http\Controllers\Api;

use App\Filters\TaskFilter;
use App\Helpers\DateHelper as D;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskController extends BaseApiController
{
    public function __construct(private TelegramService $telegram) {}

    // GET /api/me/tasks
    public function myTasks(Request $request)
    {
        $uid = $request->user()->id;
        $rows = DB::table('tasks as t')
            ->where(function ($q) use ($uid) {
                $q->where('t.user_id', $uid)
                  ->orWhereExists(function ($sub) use ($uid) {
                      $sub->select(DB::raw(1))
                          ->from('task_assignments as ta')
                          ->where('ta.user_id', $uid)
                          ->whereColumn('ta.task_id', 't.id');
                  });
            })
            ->leftJoin('bb_subscribers as bs', 'bs.id', '=', 't.bb_sub_id')
            ->leftJoin('network_devices as nd', 'nd.id', '=', 't.device_id')
            ->select(
                't.*',
                DB::raw("(SELECT GROUP_CONCAT(u2.name ORDER BY u2.name SEPARATOR '، ')
                          FROM task_assignments ta2
                          JOIN users u2 ON u2.id = ta2.user_id
                          WHERE ta2.task_id = t.id) as assigned_names"),
                'bs.name as bb_sub_name',
                'bs.phone as bb_sub_phone',
                'bs.address as bb_sub_address',
                'bs.package as bb_sub_package',
                'bs.ip_address as bb_sub_ip',
                'bs.router_name as bb_sub_router',
                'bs.wifi_ssid as bb_sub_ssid',
                'bs.wifi_password as bb_sub_wifi_pass',
                'bs.expires_on as bb_sub_expires',
                'bs.notes as bb_sub_notes',
                'nd.name as device_name',
                'nd.type as device_type',
                'nd.brand as device_brand',
                'nd.model as device_model',
                'nd.ip_address as device_ip',
                'nd.location as device_location',
                'nd.status as device_status',
                'nd.notes as device_notes'
            )
            ->orderByDesc('t.created_at')
            ->get();
        return response()->json(['rows' => $rows]);
    }

    // POST /api/tasks/extra
    public function storeExtra(Request $request)
    {
        $request->validate(['title' => 'required|string|max:300']);
        $uid = $request->user()->id;
        $now = D::now();

        $id = DB::table('tasks')->insertGetId([
            'user_id'    => $uid,
            'title'      => $this->str($request->title),
            'details'    => $this->str($request->details ?? ''),
            'due_day'    => $this->str($request->day ?? D::today()),
            'priority'   => 'normal',
            'status'     => 'submitted',
            'extra'      => 1,
            'created_at' => $now,
        ]);

        DB::table('task_assignments')->insertOrIgnore([
            'task_id'    => $id,
            'user_id'    => $uid,
            'created_at' => $now,
        ]);

        $task = DB::table('tasks')->where('id', $id)->first();
        $emp  = DB::table('users')->where('id', $uid)->first();
        $this->notifyAdmins('task_submitted',
            'مهمة إضافية بانتظار المراجعة',
            ($emp->name ?? '') . ': ' . $task->title,
            $id
        );
        $this->sendTelegramTaskAlert('مهمة إضافية بانتظار المراجعة', $emp->name ?? '', $task->title, $id);

        return response()->json(['id' => $id]);
    }

    // POST /api/tasks/:id/submit
    public function submit(Request $request, int $id)
    {
        $uid  = $request->user()->id;
        $task = DB::table('tasks')->where('id', $id)->first();
        if (!$task) return response()->json(['error' => 'غير موجود.'], 404);
        if (!$this->canAccessTask($id, $uid)) return response()->json(['error' => 'غير موجود.'], 404);
        if ($task->status !== 'open') return response()->json(['error' => 'لا يمكن تسليم المهمة.'], 422);

        DB::table('tasks')->where('id', $id)->update([
            'status'              => 'submitted',
            'submit_note'         => $this->str($request->note ?? ''),
            'submitted_at'        => D::now(),
            'submitted_by_user_id' => $uid,
        ]);

        $emp = DB::table('users')->where('id', $uid)->first();
        $this->notifyAdmins('task_submitted',
            'تم تسليم مهمة',
            ($emp->name ?? '') . ': ' . $task->title,
            $id
        );
        $this->sendTelegramTaskAlert('تم تسليم مهمة', $emp->name ?? '', $task->title, $id);

        return response()->json(['ok' => true]);
    }

    // POST /api/tasks/:id/unsubmit
    public function unsubmit(Request $request, int $id)
    {
        $uid  = $request->user()->id;
        $task = DB::table('tasks')->where('id', $id)->first();
        if (!$task) return response()->json(['error' => 'غير موجود.'], 404);
        if (!$this->canAccessTask($id, $uid)) return response()->json(['error' => 'غير موجود.'], 404);
        if ($task->status !== 'submitted') return response()->json(['error' => 'المهمة غير مسلّمة.'], 422);
        if ($task->submitted_by_user_id && $task->submitted_by_user_id != $uid) {
            return response()->json(['error' => 'يمكن فقط للموظف الذي سلّم المهمة إلغاء تسليمها.'], 403);
        }

        DB::table('tasks')->where('id', $id)->update([
            'status'               => 'open',
            'submit_note'          => '',
            'submitted_at'         => null,
            'submitted_by_user_id' => null,
        ]);
        return response()->json(['ok' => true]);
    }

    // GET /api/tasks/:id/comments
    public function comments(Request $request, int $id)
    {
        $user = $request->user();
        $task = DB::table('tasks')->where('id', $id)->first();
        if (!$task) return response()->json(['error' => 'غير موجود.'], 404);

        $isAdmin   = in_array($user->role ?? '', ['admin', 'manager']);
        $hasAccess = $isAdmin || $this->canAccessTask($id, $user->id);
        if (!$hasAccess) return response()->json(['error' => 'غير مصرح.'], 403);

        $rows = DB::table('task_comments as c')
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->where('c.task_id', $id)
            ->select('c.*', 'u.name as user_name')
            ->orderBy('c.created_at')
            ->get();

        return response()->json(['comments' => $rows]);
    }

    // POST /api/tasks/:id/comments
    public function addComment(Request $request, int $id)
    {
        $request->validate([
            'body'  => 'nullable|string|max:2000',
            'image' => 'nullable|string',
        ]);
        $user = $request->user();
        $task = DB::table('tasks')->where('id', $id)->first();
        if (!$task) return response()->json(['error' => 'غير موجود.'], 404);

        $isAdmin   = \in_array($user->role ?? '', ['admin', 'manager']);
        $hasAccess = $isAdmin || $this->canAccessTask($id, $user->id);
        if (!$hasAccess) return response()->json(['error' => 'غير مصرح.'], 403);

        $body = $this->str($request->input('body', ''));
        if (!$body && !$request->input('image')) {
            return response()->json(['error' => 'أضف نصاً أو صورة.'], 422);
        }

        $imageData = null;
        if ($request->input('image')) {
            if (!preg_match('#^data:image/(?:jpeg|png|gif|webp);base64,(.+)$#i', $request->input('image'), $m)) {
                return response()->json(['error' => 'صيغة الصورة غير مدعومة.'], 422);
            }
            $imageData = $this->resizeImageWide($m[1]);
            if (!$imageData) return response()->json(['error' => 'تعذّر معالجة الصورة أو حجمها كبير.'], 422);
        }

        $commentId = DB::table('task_comments')->insertGetId([
            'task_id'    => $id,
            'user_id'    => $user->id,
            'body'       => $body,
            'image'      => $imageData,
            'created_at' => D::now(),
        ]);

        return response()->json(['id' => $commentId]);
    }

    // GET /api/admin/tasks?status=&user=&extra=
    public function index(Request $request, TaskFilter $filter)
    {
        $this->requirePerm('tasks', 'view');
        $q = DB::table('tasks as t')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('bb_subscribers as bs', 'bs.id', '=', 't.bb_sub_id')
            ->leftJoin('network_devices as nd', 'nd.id', '=', 't.device_id')
            ->select(
                't.*',
                'u.name',
                'u.job_title',
                DB::raw("(SELECT GROUP_CONCAT(u2.name ORDER BY u2.name SEPARATOR '، ')
                          FROM task_assignments ta2
                          JOIN users u2 ON u2.id = ta2.user_id
                          WHERE ta2.task_id = t.id) as assigned_names"),
                DB::raw("(SELECT GROUP_CONCAT(ta3.user_id ORDER BY ta3.user_id SEPARATOR ',')
                          FROM task_assignments ta3
                          WHERE ta3.task_id = t.id) as assigned_user_ids"),
                'bs.name as bb_sub_name',
                'bs.phone as bb_sub_phone',
                'nd.name as device_name',
                'nd.type as device_type'
            );

        $filter->apply($q, $request);

        return response()->json(['rows' => $q->orderByDesc('t.created_at')->get()]);
    }

    // GET /api/admin/tasks/:id
    public function show(int $id)
    {
        $this->requirePerm('tasks', 'view');
        $task = DB::table('tasks as t')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('bb_subscribers as bs', 'bs.id', '=', 't.bb_sub_id')
            ->leftJoin('network_devices as nd', 'nd.id', '=', 't.device_id')
            ->select(
                't.*',
                'u.name',
                'u.job_title',
                DB::raw("(SELECT GROUP_CONCAT(u2.name ORDER BY u2.name SEPARATOR '، ')
                          FROM task_assignments ta2 JOIN users u2 ON u2.id = ta2.user_id
                          WHERE ta2.task_id = t.id) as assigned_names"),
                DB::raw("(SELECT GROUP_CONCAT(ta3.user_id ORDER BY ta3.user_id SEPARATOR ',')
                          FROM task_assignments ta3 WHERE ta3.task_id = t.id) as assigned_user_ids"),
                'bs.name as bb_sub_name',
                'bs.phone as bb_sub_phone',
                'nd.name as device_name',
                'nd.type as device_type'
            )
            ->where('t.id', $id)
            ->first();
        if (!$task) return response()->json(['error' => 'غير موجود.'], 404);
        return response()->json(['task' => $task]);
    }

    // POST /api/admin/tasks
    public function store(Request $request)
    {
        $this->requirePerm('tasks', 'add');
        $request->validate(['title' => 'required|string|max:300']);

        $userIds = [];
        if ($request->all_users) {
            $userIds = DB::table('users')->where('active', 1)->where('role', '!=', 'admin')->pluck('id')->toArray();
        } elseif ($request->user_ids) {
            $userIds = (array)$request->user_ids;
        }

        $now      = D::now();
        $title    = $this->str($request->title);
        $details  = $this->str($request->details ?? '');
        $dueDay   = $this->str($request->due_day ?? D::today());
        $priority = $this->str($request->priority ?? 'normal');
        $bbSubId  = $request->input('bb_sub_id') ? (int)$request->input('bb_sub_id') : null;
        $deviceId = $request->input('device_id')  ? (int)$request->input('device_id')  : null;

        // ONE shared task
        $taskId = DB::table('tasks')->insertGetId([
            'user_id'    => null,
            'title'      => $title,
            'details'    => $details,
            'due_day'    => $dueDay,
            'priority'   => $priority,
            'status'     => 'open',
            'extra'      => 0,
            'bb_sub_id'  => $bbSubId,
            'device_id'  => $deviceId,
            'created_at' => $now,
        ]);

        foreach ($userIds as $uid) {
            DB::table('task_assignments')->insertOrIgnore([
                'task_id'    => $taskId,
                'user_id'    => (int)$uid,
                'created_at' => $now,
            ]);
            $this->notify((int)$uid, 'task_assigned', 'مهمة جديدة', $title, $taskId);
        }

        return response()->json(['id' => $taskId]);
    }

    // PUT /api/admin/tasks/:id
    public function update(Request $request, int $id)
    {
        $this->requirePerm('tasks', 'edit');
        $task = DB::table('tasks')->where('id', $id)->first();
        if (!$task) return response()->json(['error' => 'غير موجود.'], 404);

        $request->validate(['title' => 'required|string|max:300']);

        $data = [
            'title'      => $this->str($request->input('title')),
            'details'    => $this->str($request->input('details', '')),
            'due_day'    => $this->str($request->input('due_day', '')),
            'priority'   => $this->str($request->input('priority', 'normal')),
            'admin_note' => $this->str($request->input('admin_note', $task->admin_note ?? '')),
        ];

        if ($request->has('bb_sub_id')) {
            $data['bb_sub_id'] = $request->input('bb_sub_id') ? (int)$request->input('bb_sub_id') : null;
        }
        if ($request->has('device_id')) {
            $data['device_id'] = $request->input('device_id') ? (int)$request->input('device_id') : null;
        }

        DB::table('tasks')->where('id', $id)->update($data);

        // Update assignments if user_ids sent
        if ($request->has('user_ids') || $request->input('all_users')) {
            $now = D::now();
            if ($request->input('all_users')) {
                $userIds = DB::table('users')->where('active', 1)->where('role', '!=', 'admin')->pluck('id')->toArray();
            } else {
                $userIds = array_map('intval', (array)$request->input('user_ids', []));
            }
            DB::table('task_assignments')->where('task_id', $id)->delete();
            foreach ($userIds as $uid) {
                DB::table('task_assignments')->insertOrIgnore([
                    'task_id'    => $id,
                    'user_id'    => $uid,
                    'created_at' => $now,
                ]);
            }
        }

        return response()->json(['ok' => true]);
    }

    // POST /api/admin/tasks/close-all
    public function closeAll(Request $request)
    {
        $this->requirePerm('tasks', 'edit');
        $q = DB::table('tasks')->where('status', 'submitted');
        if ($request->query('user_id')) $q->where('user_id', (int)$request->query('user_id'));

        $tasks = (clone $q)->get();
        $q->update(['status' => 'closed', 'closed_at' => D::now()]);

        foreach ($tasks as $t) {
            foreach ($this->getAssignedUserIds($t->id, $t->user_id) as $uid) {
                $this->notify($uid, 'task_closed', 'تم قبول المهمة', $t->title, $t->id);
            }
        }

        return response()->json(['ok' => true]);
    }

    // POST /api/admin/tasks/:id/close
    public function close(Request $request, int $id)
    {
        $this->requirePerm('tasks', 'edit');
        $task = DB::table('tasks')->where('id', $id)->first();
        DB::table('tasks')->where('id', $id)->update([
            'status'    => 'closed',
            'admin_note'=> $this->str($request->note ?? ''),
            'closed_at' => D::now(),
        ]);

        if ($task) {
            foreach ($this->getAssignedUserIds($id, $task->user_id) as $uid) {
                $this->notify($uid, 'task_closed', 'تم قبول المهمة', $task->title, $id);
            }
        }

        return response()->json(['ok' => true]);
    }

    // POST /api/admin/tasks/:id/reopen
    public function reopen(Request $request, int $id)
    {
        $this->requirePerm('tasks', 'edit');
        $task = DB::table('tasks')->where('id', $id)->first();
        DB::table('tasks')->where('id', $id)->update([
            'status'       => 'open',
            'admin_note'   => $this->str($request->note ?? ''),
            'submitted_at' => null,
            'closed_at'    => null,
        ]);

        if ($task) {
            foreach ($this->getAssignedUserIds($id, $task->user_id) as $uid) {
                $this->notify($uid, 'task_reopened', 'تم إعادة فتح مهمة', $task->title, $id);
            }
        }

        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/tasks/:id
    public function destroy(int $id)
    {
        $this->requirePerm('tasks', 'delete');
        DB::table('task_assignments')->where('task_id', $id)->delete();
        DB::table('task_comments')->where('task_id', $id)->delete();
        DB::table('tasks')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // --- Helpers ---

    private function canAccessTask(int $taskId, int $userId): bool
    {
        $task = DB::table('tasks')->where('id', $taskId)->first();
        if (!$task) return false;
        if ($task->user_id == $userId) return true;
        return DB::table('task_assignments')
            ->where('task_id', $taskId)
            ->where('user_id', $userId)
            ->exists();
    }

    private function getAssignedUserIds(int $taskId, $directUserId = null): array
    {
        $ids = DB::table('task_assignments')->where('task_id', $taskId)->pluck('user_id')->toArray();
        if (empty($ids) && $directUserId) $ids = [$directUserId];
        return array_unique($ids);
    }

    private function sendTelegramTaskAlert(string $event, string $empName, string $taskTitle, int $taskId): void
    {
        $s      = DB::table('settings')->pluck('value', 'key');
        $token  = $s['telegram_bot_token']       ?? '';
        $chatId = $s['telegram_tasks_chat_id']   ?? $s['telegram_chat_id'] ?? '';
        if (!$token || !$chatId) return;
        if (($s['tg_tasks_enabled'] ?? '1') === '0') return;

        $url  = rtrim(config('app.url'), '/') . '/#/atasks?task=' . $taskId;
        $text = "📋 {$event}\n👤 {$empName}\n📌 {$taskTitle}\n🔗 {$url}";
        $this->telegram->send($token, $chatId, $text);
    }

    private function notify(int $userId, string $type, string $title, string $body = '', ?int $taskId = null): void
    {
        DB::table('notifications')->insert([
            'user_id'    => $userId,
            'type'       => $type,
            'title'      => $title,
            'body'       => $body,
            'task_id'    => $taskId,
            'read_at'    => null,
            'created_at' => D::now(),
        ]);
    }

    private function notifyAdmins(string $type, string $title, string $body = '', ?int $taskId = null): void
    {
        $adminIds = DB::table('users')->where('role', 'admin')->pluck('id');
        foreach ($adminIds as $aid) {
            $this->notify($aid, $type, $title, $body, $taskId);
        }
    }
}
