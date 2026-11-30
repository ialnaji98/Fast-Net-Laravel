<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OvertimeController extends BaseApiController
{
    // POST /api/overtime
    public function store(Request $request)
    {
        $request->validate([
            'day'   => 'required|string',
            'hours' => 'required|numeric|min:0.5|max:24',
        ]);

        $uid = $request->user()->id;
        $now = D::now();

        $id = DB::table('overtime')->insertGetId([
            'user_id'    => $uid,
            'day'        => $this->str($request->day),
            'hours'      => $this->num($request->hours),
            'note'       => $this->str($request->note ?? ''),
            'status'     => 'pending',
            'created_at' => $now,
        ]);

        return response()->json(['id' => $id]);
    }

    // DELETE /api/overtime/:id
    public function destroy(Request $request, int $id)
    {
        $uid = $request->user()->id;
        $row = DB::table('overtime')->where('id', $id)->where('user_id', $uid)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);
        if ($row->status !== 'pending') return response()->json(['error' => 'لا يمكن حذف طلب محسوم.'], 422);

        DB::table('overtime')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // GET /api/admin/overtime?status=
    public function index(Request $request)
    {
        $this->requirePerm('attendance', 'view');
        $status = $request->query('status');

        $q = DB::table('overtime as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->select('o.*', 'u.name', 'u.job_title');

        if ($status) $q->where('o.status', $status);

        return response()->json(['rows' => $q->orderByDesc('o.day')->get()]);
    }

    // POST /api/admin/overtime/:id/decide
    public function decide(Request $request, int $id)
    {
        $this->requirePerm('attendance', 'edit');
        $request->validate(['status' => 'required|in:approved,rejected,pending']);

        $data = ['status' => $request->status];
        if ($request->has('hours') && $request->status === 'approved') {
            $data['hours'] = $this->num($request->hours);
        }

        DB::table('overtime')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }
}
