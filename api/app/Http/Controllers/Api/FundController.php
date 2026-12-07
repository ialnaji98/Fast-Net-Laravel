<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FundController extends BaseApiController
{
    // GET /admin/funds
    public function index()
    {
        $this->requirePerm('finance', 'view');

        $accounts = DB::table('payment_accounts')->orderBy('name')->get();
        $funds    = [];

        // Cash fund (account_id = NULL)
        $funds[] = $this->buildFund(null, 'cash', 'النقد', '');

        // Electronic account funds
        foreach ($accounts as $acct) {
            $funds[] = $this->buildFund($acct->id, $acct->type, $acct->name, $acct->bank ?? '');
        }

        return response()->json(['funds' => $funds]);
    }

    private function buildFund(?int $accountId, string $type, string $name, string $bank = ''): array
    {
        $isNull = $accountId === null;

        $bbIn = (float) DB::table('bb_credits')
            ->when($isNull,
                fn($q) => $q->where(fn($q2) => $q2
                    ->whereNull('pay_account_id')->where(fn($q3) => $q3->where('method', 'cash')->orWhere('method', ''))
                ),
                fn($q) => $q->where(fn($q2) => $q2
                    ->where('pay_account_id', $accountId)
                    ->orWhere(fn($q3) => $q3->whereNull('pay_account_id')->where('method', $type))
                )
            )
            ->sum('amount');

        $subIn = (float) DB::table('subscriber_payments')
            ->when($isNull,
                fn($q) => $q->where(fn($q2) => $q2
                    ->whereNull('pay_account_id')->where(fn($q3) => $q3->where('method', 'cash')->orWhere('method', ''))
                ),
                fn($q) => $q->where(fn($q2) => $q2
                    ->where('pay_account_id', $accountId)
                    ->orWhere(fn($q3) => $q3->whereNull('pay_account_id')->where('method', $type))
                )
            )
            ->sum('amount');

        $manualIn = (float) DB::table('fund_transactions')
            ->when($isNull, fn($q) => $q->whereNull('account_id'),
                           fn($q) => $q->where('account_id', $accountId))
            ->where('type', 'deposit')
            ->sum('amount');

        $expOut = (float) DB::table('expenses')
            ->when($isNull, fn($q) => $q->whereNull('pay_account_id'),
                           fn($q) => $q->where('pay_account_id', $accountId))
            ->sum('amount');

        $distOut = (float) DB::table('distributor_payments')
            ->when($isNull, fn($q) => $q->whereNull('pay_account_id'),
                           fn($q) => $q->where('pay_account_id', $accountId))
            ->sum('amount');

        $manualOut = (float) DB::table('fund_transactions')
            ->when($isNull, fn($q) => $q->whereNull('account_id'),
                           fn($q) => $q->where('account_id', $accountId))
            ->where('type', 'withdrawal')
            ->sum('amount');

        $salaryOut = (float) DB::table('salaries')
            ->when($isNull,
                fn($q) => $q->where(fn($q2) => $q2
                    ->whereNull('pay_account_id')->where(fn($q3) => $q3->where('method', 'cash')->orWhere('method', ''))
                ),
                fn($q) => $q->where(fn($q2) => $q2
                    ->where('pay_account_id', $accountId)
                    ->orWhere(fn($q3) => $q3->whereNull('pay_account_id')->where('method', $type))
                )
            )
            ->sum('net');

        $advOut = (float) DB::table('money_requests')
            ->where('type', 'advance')
            ->where('status', 'approved')
            ->when($isNull, fn($q) => $q->whereNull('pay_account_id'),
                           fn($q) => $q->where('pay_account_id', $accountId))
            ->sum('amount');

        $totalIn  = $bbIn + $subIn + $manualIn;
        $totalOut = $expOut + $distOut + $manualOut + $salaryOut + $advOut;

        return [
            'id'      => $accountId,
            'type'    => $type,
            'name'    => $name,
            'bank'    => $bank,
            'in'      => round($totalIn, 2),
            'out'     => round($totalOut, 2),
            'balance' => round($totalIn - $totalOut, 2),
        ];
    }

    // GET /admin/funds/{id}/transactions  (id=0 → cash)
    public function transactions(int $id)
    {
        $this->requirePerm('finance', 'view');

        $isCash = $id === 0;

        if ($isCash) {
            $fund     = ['id' => null, 'name' => 'النقد', 'type' => 'cash'];
            $acctType = '';
        } else {
            $acct = DB::table('payment_accounts')->where('id', $id)->first();
            if (!$acct) return response()->json(['error' => 'غير موجود'], 404);
            $fund     = ['id' => $acct->id, 'name' => $acct->name, 'type' => $acct->type];
            $acctType = $acct->type ?? '';
        }

        // BB credits → deposits
        $bbQ = DB::table('bb_credits as bc')
            ->leftJoin('bb_subscribers as s', 's.id', '=', 'bc.subscriber_id')
            ->select(
                DB::raw("'bb_credit' as source"),
                'bc.id as ref_id',
                'bc.day',
                'bc.amount as credit',
                DB::raw('0.00 as debit'),
                DB::raw("CONCAT('دفعة برودباند - ', s.name) as note")
            );
        if ($isCash) {
            $bbQ->where(fn($q) => $q
                ->whereNull('bc.pay_account_id')
                ->where(fn($q2) => $q2->where('bc.method', 'cash')->orWhere('bc.method', ''))
            );
        } else {
            $bbQ->where(fn($q) => $q
                ->where('bc.pay_account_id', $id)
                ->orWhere(fn($q2) => $q2->whereNull('bc.pay_account_id')->where('bc.method', $acctType))
            );
        }

        // Subscriber payments → deposits
        $subQ = DB::table('subscriber_payments as sp')
            ->leftJoin('subscribers as s2', 's2.id', '=', 'sp.subscriber_id')
            ->select(
                DB::raw("'subscriber_payment' as source"),
                'sp.id as ref_id',
                'sp.day',
                'sp.amount as credit',
                DB::raw('0.00 as debit'),
                DB::raw("CONCAT('دفعة مشترك - ', s2.name) as note")
            );
        if ($isCash) {
            $subQ->where(fn($q) => $q
                ->whereNull('sp.pay_account_id')
                ->where(fn($q2) => $q2->where('sp.method', 'cash')->orWhere('sp.method', ''))
            );
        } else {
            $subQ->where(fn($q) => $q
                ->where('sp.pay_account_id', $id)
                ->orWhere(fn($q2) => $q2->whereNull('sp.pay_account_id')->where('sp.method', $acctType))
            );
        }

        // Expenses → withdrawals
        $expQ = DB::table('expenses')
            ->select(
                DB::raw("'expense' as source"),
                DB::raw('id as ref_id'),
                'day',
                DB::raw('0.00 as credit'),
                'amount as debit',
                DB::raw("CASE WHEN paid_to != '' THEN paid_to WHEN note != '' THEN note ELSE category END as note")
            );
        if ($isCash) $expQ->whereNull('pay_account_id');
        else         $expQ->where('pay_account_id', $id);

        // Distributor payments → withdrawals
        $distQ = DB::table('distributor_payments as p')
            ->leftJoin('distributors as d', 'd.id', '=', 'p.distributor_id')
            ->select(
                DB::raw("'distributor_payment' as source"),
                'p.id as ref_id',
                'p.day',
                DB::raw('0.00 as credit'),
                'p.amount as debit',
                DB::raw("CONCAT('دفعة موزع - ', d.name) as note")
            );
        if ($isCash) $distQ->whereNull('p.pay_account_id');
        else         $distQ->where('p.pay_account_id', $id);

        // Manual fund transactions
        $manQ = DB::table('fund_transactions')
            ->select(
                DB::raw("'manual' as source"),
                DB::raw('id as ref_id'),
                'day',
                DB::raw("CASE WHEN type='deposit' THEN amount ELSE 0.00 END as credit"),
                DB::raw("CASE WHEN type='withdrawal' THEN amount ELSE 0.00 END as debit"),
                'note'
            );
        if ($isCash) $manQ->whereNull('account_id');
        else         $manQ->where('account_id', $id);

        // Salaries → withdrawals
        $salQ = DB::table('salaries as s')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->select(
                DB::raw("'salary' as source"),
                's.id as ref_id',
                // monthly key is YYYY-MM, weekly key is already a full date
                DB::raw("CASE WHEN LENGTH(s.month) = 7 THEN CONCAT(s.month, '-01') ELSE s.month END as day"),
                DB::raw('0.00 as credit'),
                's.net as debit',
                DB::raw("CONCAT('راتب - ', u.name) as note")
            );
        if ($isCash) {
            $salQ->where(fn($q) => $q
                ->whereNull('s.pay_account_id')
                ->where(fn($q2) => $q2->where('s.method', 'cash')->orWhere('s.method', ''))
            );
        } else {
            $salQ->where(fn($q) => $q
                ->where('s.pay_account_id', $id)
                ->orWhere(fn($q2) => $q2->whereNull('s.pay_account_id')->where('s.method', $acctType))
            );
        }

        // Advances → withdrawals
        $advQ = DB::table('money_requests as mr')
            ->leftJoin('users as u', 'u.id', '=', 'mr.user_id')
            ->select(
                DB::raw("'advance' as source"),
                'mr.id as ref_id',
                'mr.day',
                DB::raw('0.00 as credit'),
                'mr.amount as debit',
                DB::raw("CONCAT('سلفة - ', u.name) as note")
            )
            ->where('mr.type', 'advance')
            ->where('mr.status', 'approved');
        if ($isCash) $advQ->whereNull('mr.pay_account_id');
        else         $advQ->where('mr.pay_account_id', $id);

        $rows = collect()
            ->merge($bbQ->get())
            ->merge($subQ->get())
            ->merge($expQ->get())
            ->merge($distQ->get())
            ->merge($manQ->get())
            ->merge($salQ->get())
            ->merge($advQ->get())
            ->sortByDesc(fn($r) => $r->day . str_pad((string)$r->ref_id, 10, '0', STR_PAD_LEFT))
            ->values();

        return response()->json(['fund' => $fund, 'rows' => $rows]);
    }

    // POST /admin/funds/{id}/transactions  (id=0 → cash)
    public function storeTransaction(Request $request, int $id)
    {
        $this->requirePerm('finance', 'add');
        $request->validate([
            'type'   => 'required|in:deposit,withdrawal',
            'amount' => 'required|numeric|min:0.01',
            'day'    => 'required|string',
        ]);

        $isCash    = $id === 0;
        $accountId = $isCash ? null : $id;

        if (!$isCash && !DB::table('payment_accounts')->where('id', $id)->exists()) {
            return response()->json(['error' => 'الحساب غير موجود'], 404);
        }

        DB::table('fund_transactions')->insert([
            'account_id' => $accountId,
            'type'       => $request->type,
            'amount'     => (float) $request->amount,
            'day'        => $this->str($request->day),
            'note'       => $this->str($request->input('note', '')),
            'user_id'    => $request->user()->id,
            'created_at' => D::now(),
        ]);

        return response()->json(['ok' => true]);
    }

    // DELETE /admin/fund-transactions/{id}
    public function destroyTransaction(int $id)
    {
        $this->requirePerm('finance', 'delete');
        DB::table('fund_transactions')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
