<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use App\Helpers\SettingsHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalaryController extends BaseApiController
{
    // GET /api/admin/salaries?month=YYYY-MM
    public function index(Request $request)
    {
        $this->requirePerm('finance', 'view');
        $month = $request->query('month', D::monthOf());

        $rows = DB::table('salaries as s')
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->where('s.month', $month)
            ->select('s.*', 'u.name', 'u.job_title')
            ->orderBy('u.name')
            ->get();

        return response()->json(['rows' => $rows, 'month' => $month]);
    }

    // GET /api/admin/salaries/suggest?user_id=&month=YYYY-MM
    public function suggest(Request $request)
    {
        $this->requirePerm('finance', 'view');
        $uid   = (int)$request->query('user_id');
        $month = $request->query('month', D::monthOf());
        $cfg   = SettingsHelper::get();

        $user = DB::table('users')->where('id', $uid)->first();
        if (!$user) return response()->json(['error' => 'موظف غير موجود.'], 404);

        $overtimeRows = DB::table('overtime')
            ->where('user_id', $uid)
            ->where('status', 'approved')
            ->where('day', 'like', "$month%")
            ->get();

        $overtimeHours = $overtimeRows->sum('hours');
        $overtimeRate  = $cfg['overtime_rate'] ?? 12;
        $overtimePay   = round($overtimeHours * $overtimeRate, 2);

        $advances = DB::table('money_requests')
            ->where('user_id', $uid)
            ->where('status', 'approved')
            ->where('repaid', 0)
            ->get(['id', 'amount', 'reason', 'created_at']);

        $advancesTotal = $advances->sum('amount');

        $already = DB::table('salaries')
            ->where('user_id', $uid)
            ->where('month', $month)
            ->count();

        return response()->json([
            'base'          => (float)($user->base_salary ?? 0),
            'overtime_hours'=> (float)$overtimeHours,
            'overtime_rate' => (float)$overtimeRate,
            'overtime_pay'  => (float)$overtimePay,
            'advances'      => $advances,
            'advances_total'=> (float)$advancesTotal,
            'method'        => $user->payout_type ?? 'cash',
            'already'       => $already,
        ]);
    }

    // POST /api/admin/salaries
    public function store(Request $request)
    {
        $this->requirePerm('finance', 'add');
        $request->validate([
            'user_id' => 'required|integer',
            'month'   => 'required|string',
            'net'     => 'required|numeric',
        ]);

        $now = D::now();
        $id  = DB::table('salaries')->insertGetId([
            'user_id'        => (int)$request->user_id,
            'month'          => $this->str($request->month),
            'base'           => $this->num($request->base ?? 0),
            'overtime_hours' => $this->num($request->overtime_hours ?? 0),
            'overtime_pay'   => $this->num($request->overtime_pay ?? 0),
            'bonus'          => $this->num($request->bonus ?? 0),
            'deductions'     => $this->num($request->deductions ?? 0),
            'net'            => $this->num($request->net),
            'method'         => $this->str($request->method ?? 'cash'),
            'note'           => $this->str($request->note ?? ''),
            'paid_at'        => $now,
            'received_at'    => null,
        ]);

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
        $this->requirePerm('finance', 'delete');
        DB::table('salaries')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
