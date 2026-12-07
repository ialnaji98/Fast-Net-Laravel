<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Support\Facades\DB;

class DashboardController extends BaseApiController
{
    public function index()
    {
        $this->requireAdmin();
        $today = D::today();
        $month = D::monthOf();
        $week  = D::weekOf($today);

        // Employees
        $totalEmps = DB::table('users')->where('role', '!=', 'admin')->where('active', 1)->count();

        // Includes an overnight shift that started yesterday and is still open.
        $presentIds = DB::table('attendance')
            ->where(function ($q) use ($today) {
                $q->where('day', $today)
                  ->orWhere(fn($q2) => $q2->where('day', D::addDays($today, -1))->whereNull('check_out'));
            })
            ->pluck('user_id')
            ->unique()->toArray();

        $onLeaveIds = DB::table('leaves')
            ->where('status', 'approved')
            ->where('from_day', '<=', $today)
            ->where('to_day', '>=', $today)
            ->pluck('user_id')->toArray();

        $present = count($presentIds);
        $absent  = $totalEmps - $present - count(array_diff($onLeaveIds, $presentIds));

        // Cards today / month
        $cardsToday = DB::table('card_sales')->where('day', $today)->sum('qty');
        $cardsMonth = DB::table('card_sales')->where('day', 'like', "$month%")->sum('qty');

        // Cards series (last 30 days)
        $cardsSeries = DB::table('card_sales')
            ->select('day', DB::raw('SUM(qty) as qty'))
            ->where('day', '>=', D::addDays($today, -29))
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        // Cards by type
        $cardsByType = DB::table('card_sales as cs')
            ->join('card_categories as cc', 'cc.id', '=', 'cs.category_id')
            ->select('cc.name', DB::raw('SUM(cs.qty) as qty'), DB::raw('SUM(cs.net) as net'))
            ->where('cs.day', 'like', "$month%")
            ->groupBy('cc.id', 'cc.name')
            ->get();

        // Distributors summary
        $distributors = DB::table('distributors')->get()->map(function ($d) {
            $entries  = DB::table('distributor_entries')->where('distributor_id', $d->id)->get();
            $sheets   = $entries->where('kind', 'sheet')->sum('total');
            $debt     = $entries->where('kind', 'debt')->sum('total');
            $credit   = $entries->where('kind', 'credit')->sum('total');
            $owed     = round(($d->opening_balance ?? 0) + $sheets + $debt - $credit, 2);
            $paid     = round(DB::table('distributor_payments')->where('distributor_id', $d->id)->sum('amount'), 2);
            return ['id' => $d->id, 'name' => $d->name, 'owed' => $owed, 'remaining' => round($owed - $paid, 2)];
        });

        // Tasks
        $tasksOpen      = DB::table('tasks')->where('status', 'open')->count();
        $tasksSubmitted = DB::table('tasks')->where('status', 'submitted')->count();
        $tasksExtraMonth= DB::table('tasks')->where('extra', 1)
            ->where('created_at', '>=', D::gazaTime(substr($month, 0, 7) . '-01', '00:00'))
            ->count();

        // Money & overtime
        $moneyPending    = DB::table('money_requests')->where('status', 'pending')->count();
        $overtimePending = DB::table('overtime')->where('status', 'pending')->count();

        // Broadband
        $bb  = DB::table('bb_subscribers')->where('kind', 'broadband')->count();
        $acc = DB::table('bb_subscribers')->where('kind', 'account')->count();

        // Month's spending = everything the company paid out this month:
        // general expenses (approved employee expense requests land here too),
        // salaries (by payment date), approved advances and card purchases.
        $monthStartMs = D::gazaTime("$month-01", '00:00');
        $nextMonthMs  = D::gazaTime(D::addMonths("$month-01", 1), '00:00');
        $spend = [
            'expenses'  => (float)DB::table('expenses')->where('day', 'like', "$month%")->sum('amount'),
            'salaries'  => (float)DB::table('salaries')->where('paid_at', '>=', $monthStartMs)->where('paid_at', '<', $nextMonthMs)->sum('net'),
            'advances'  => (float)DB::table('money_requests')->where('type', 'advance')->where('status', 'approved')->where('day', 'like', "$month%")->sum('amount'),
            'purchases' => (float)DB::table('card_purchases')->where('day', 'like', "$month%")->sum('total'),
        ];
        $expensesMonth = array_sum($spend);

        // Out now (open exits)
        $outNow = DB::table('exits')->whereNull('back_at')->count();

        // Pending
        $exitsPending  = DB::table('exits')->where('status', 'pending')->count();
        $leavesPending = DB::table('leaves')->where('status', 'pending')->count();

        // Salaries this month (monthly key YYYY-MM or weekly key YYYY-MM-DD)
        $salariesWeek = DB::table('salaries')->where('month', 'like', $month . '%')->sum('net');

        // Submitted tasks
        $submittedTasks = DB::table('tasks as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->where('t.status', 'submitted')
            ->select('t.*', 'u.name')
            ->get();

        return response()->json([
            'employees'       => $totalEmps,
            'present'         => $present,
            'absent'          => max(0, $absent),
            'on_leave'        => count($onLeaveIds),
            'cards_today'     => (int)$cardsToday,
            'cards_month'     => (int)$cardsMonth,
            'cards_series'    => $cardsSeries,
            'cards_by_type'   => $cardsByType,
            'distributors'    => $distributors,
            'tasks_open'      => $tasksOpen,
            'tasks_submitted' => $tasksSubmitted,
            'tasks_extra_month'=> $tasksExtraMonth,
            'money_pending'   => $moneyPending,
            'overtime_pending'=> $overtimePending,
            'bb'              => $bb,
            'acc'             => $acc,
            'expenses_month'  => round($expensesMonth, 2),
            'expenses_breakdown' => $spend,
            'out_now'         => $outNow,
            'exits_pending'   => $exitsPending,
            'leaves_pending'  => $leavesPending,
            'salaries_week'   => (float)$salariesWeek,
            'submitted_tasks' => $submittedTasks,
        ]);
    }
}
