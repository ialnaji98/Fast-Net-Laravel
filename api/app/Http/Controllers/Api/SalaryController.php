<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use App\Helpers\SettingsHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalaryController extends BaseApiController
{
    // GET /api/admin/salaries?week=YYYY-MM-DD
    public function index(Request $request)
    {
        $this->requireAdmin();
        $week = $request->query('week', D::weekOf(D::today()));

        $rows = DB::table('salaries as s')
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->where('s.week', $week)
            ->select('s.*', 'u.name', 'u.job_title')
            ->orderBy('u.name')
            ->get();

        return response()->json(['rows' => $rows, 'week' => $week]);
    }

    // GET /api/admin/salaries/suggest?user_id=&week=
    public function suggest(Request $request)
    {
        $this->requireAdmin();
        $uid  = (int)$request->query('user_id');
        $week = $request->query('week', D::weekOf(D::today()));
        $cfg  = SettingsHelper::get();

        $user = DB::table('users')->where('id', $uid)->first();
        if (!$user) return response()->json(['error' => 'موظف غير موجود.'], 404);

        $weekEnd = D::addDays($week, 6);

        $overtimeRows = DB::table('overtime')
            ->where('user_id', $uid)
            ->where('status', 'approved')
            ->where('day', '>=', $week)
            ->where('day', '<=', $weekEnd)
            ->get();

        $overtimeHours = $overtimeRows->sum('hours');
        $overtimeRate  = $cfg['overtime_rate'];
        $overtimePay   = $overtimeHours * $overtimeRate;

        $advances = DB::table('money_requests')
            ->where('user_id', $uid)
            ->where('status', 'approved')
            ->where('repaid', 0)
            ->get(['id','amount','reason','created_at']);

        $advancesTotal = $advances->sum('amount');

        $already = DB::table('salaries')
            ->where('user_id', $uid)
            ->where('week', $week)
            ->count();

        return response()->json([
            'base'          => (float)($user->base_salary ?? 0),
            'overtime_hours'=> $overtimeHours,
            'overtime_rate' => $overtimeRate,
            'overtime_pay'  => $overtimePay,
            'advances'      => $advances,
            'advances_total'=> $advancesTotal,
            'method'        => $user->payout_type ?? 'cash',
            'already'       => $already,
        ]);
    }

    // POST /api/admin/salaries
    public function store(Request $request)
    {
        $this->requireAdmin();
        $request->validate([
            'user_id' => 'required|integer',
            'week'    => 'required|string',
            'amount'  => 'required|numeric',
        ]);

        $now = D::now();
        $id  = DB::table('salaries')->insertGetId([
            'user_id'    => (int)$request->user_id,
            'week'       => $this->str($request->week),
            'amount'     => $this->num($request->amount),
            'method'     => $this->str($request->method ?? 'cash'),
            'note'       => $this->str($request->note ?? ''),
            'received'   => 0,
            'created_at' => $now,
        ]);

        // Mark advances as repaid
        if ($request->advance_ids) {
            DB::table('money_requests')
                ->whereIn('id', (array)$request->advance_ids)
                ->update(['repaid' => 1, 'repaid_at' => $now]);
        }

        return response()->json(['id' => $id]);
    }

    // DELETE /api/admin/salaries/:id
    public function destroy(int $id)
    {
        $this->requireAdmin();
        DB::table('salaries')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
