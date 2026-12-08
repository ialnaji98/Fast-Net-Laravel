<?php

namespace App\Http\Controllers\Api;

use App\Filters\LeaveFilter;
use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveController extends BaseApiController
{
    // GET /api/me/leaves
    public function myLeaves(Request $request)
    {
        $uid  = $request->user()->id;
        $rows = DB::table('leaves')->where('user_id', $uid)->orderByDesc('from_day')->get();
        return response()->json(['rows' => $rows]);
    }

    // POST /api/leaves
    public function store(Request $request)
    {
        $request->validate([
            'from_day' => 'required|string',
            'to_day'   => 'required|string',
            'reason'   => 'required|string|max:500',
        ]);

        $uid  = $request->user()->id;
        $from = $this->str($request->from_day);
        $to   = $this->str($request->to_day);

        $overlap = DB::table('leaves')
            ->where('user_id', $uid)
            ->where('from_day', '<=', $to)
            ->where('to_day',   '>=', $from)
            ->exists();
        if ($overlap) {
            return response()->json(['error' => 'يوجد إجازة مسجلة تتداخل مع هذه الفترة.'], 422);
        }

        $now = D::now();

        $id = DB::table('leaves')->insertGetId([
            'user_id'    => $uid,
            'from_day'   => $this->str($request->from_day),
            'to_day'     => $this->str($request->to_day),
            'reason'     => $this->str($request->reason),
            'status'     => 'pending',
            'created_at' => $now,
        ]);

        return response()->json(['id' => $id]);
    }

    // DELETE /api/leaves/:id
    public function destroy(Request $request, int $id)
    {
        $uid = $request->user()->id;
        $row = DB::table('leaves')->where('id', $id)->where('user_id', $uid)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);
        if ($row->status !== 'pending') return response()->json(['error' => 'لا يمكن إلغاء إجازة محسومة.'], 422);
        DB::table('leaves')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // GET /api/admin/leaves?status=
    public function index(Request $request, LeaveFilter $filter)
    {
        $this->requirePerm('leaves', 'view');
        $q = DB::table('leaves as l')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->select('l.*', 'u.name', 'u.job_title');

        $filter->apply($q, $request);

        return response()->json(['rows' => $q->orderByDesc('l.from_day')->get()]);
    }

    // POST /api/admin/leaves
    public function storeAdmin(Request $request)
    {
        $this->requirePerm('leaves', 'add');
        $request->validate([
            'user_id'  => 'required|integer',
            'from_day' => 'required|string',
            'to_day'   => 'required|string',
        ]);

        $from = $this->str($request->from_day);
        $to   = $this->str($request->to_day);

        $overlap = DB::table('leaves')
            ->where('user_id', (int)$request->user_id)
            ->where('from_day', '<=', $to)
            ->where('to_day',   '>=', $from)
            ->exists();
        if ($overlap) {
            return response()->json(['error' => 'يوجد إجازة مسجلة تتداخل مع هذه الفترة.'], 422);
        }

        $now = D::now();
        $id  = DB::table('leaves')->insertGetId([
            'user_id'    => (int)$request->user_id,
            'from_day'   => $from,
            'to_day'     => $to,
            'reason'     => $this->str($request->reason ?? ''),
            'status'     => 'approved',
            'admin_note' => $this->str($request->admin_note ?? ''),
            'decided_at' => $now,
            'created_at' => $now,
        ]);
        return response()->json(['id' => $id]);
    }

    // POST /api/admin/leaves/:id/decide
    public function decide(Request $request, int $id)
    {
        $this->requirePerm('leaves', 'approve');
        $request->validate(['status' => 'required|in:approved,rejected']);
        DB::table('leaves')->where('id', $id)->update([
            'status'     => $request->status,
            'admin_note' => $this->str($request->admin_note ?? ''),
            'decided_at' => D::now(),
        ]);
        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/leaves/:id
    public function destroyAdmin(int $id)
    {
        $this->requirePerm('leaves', 'delete');
        DB::table('leaves')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
