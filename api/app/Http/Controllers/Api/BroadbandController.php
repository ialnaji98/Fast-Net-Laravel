<?php

namespace App\Http\Controllers\Api;

use App\Filters\BroadbandFilter;
use App\Helpers\DateHelper as D;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BroadbandController extends BaseApiController
{
    /** Append 23:59 to a YYYY-MM-DD date string for end-of-day expiry storage. */
    private function withEOD(string $date): string
    {
        $d = substr($date, 0, 10);
        return $d ? $d . ' 23:59' : '';
    }

    /** Extract just the YYYY-MM-DD part from a stored expiry (may include HH:MM). */
    private function expDate(string $exp): string
    {
        return substr($exp, 0, 10);
    }

    /**
     * Calculate period end date: period_start + N months - 1 day.
     * e.g. 2026-12-01 + 1 month = 2026-12-31
     *      2026-12-15 + 1 month = 2027-01-14
     */
    private function calcPeriodEnd(string $periodStart, int $months = 1): string
    {
        return Carbon::parse($periodStart)
            ->addMonths(max(1, $months))
            ->subDay()
            ->format('Y-m-d');
    }

    // GET /api/admin/broadband/monthly-report?month=YYYY-MM
    public function monthlyReport(Request $request)
    {
        $this->requirePerm('broadband', 'view');
        $month = $request->query('month', date('Y-m'));

        $subs = DB::table('bb_subscribers')
            ->where('active', 1)
            ->select('id', 'name', 'price', 'balance', 'is_free')
            ->orderBy('name')
            ->get();

        if ($subs->isEmpty()) {
            return response()->json(['total_due'=>0,'total_paid'=>0,'remaining'=>0,'subscribers'=>[],'free_subscribers'=>[]]);
        }

        $payingSubs = $subs->filter(fn($s) => !$s->is_free)->values();
        $freeSubs   = $subs->filter(fn($s) => $s->is_free)->values();

        $subIds = $payingSubs->pluck('id')->toArray();

        $payments = $subIds ? DB::table('bb_payments')
            ->whereIn('subscriber_id', $subIds)
            ->where('for_month', $month)
            ->select('subscriber_id', DB::raw('SUM(amount) as paid'))
            ->groupBy('subscriber_id')
            ->pluck('paid', 'subscriber_id') : collect();

        $rows     = [];
        $totalDue = 0;
        $totalPaid = 0;

        foreach ($payingSubs as $s) {
            $paid       = (float)($payments[$s->id] ?? 0);
            $price      = (float)$s->price;
            $totalDue  += $price;
            $totalPaid += $paid;
            $rows[] = [
                'id'      => $s->id,
                'name'    => $s->name,
                'price'   => $price,
                'paid'    => $paid,
                'balance' => (float)$s->balance,
                'is_paid' => $paid > 0,
            ];
        }

        // Sort: unpaid first, then by name
        usort($rows, fn($a, $b) => $a['is_paid'] <=> $b['is_paid'] ?: strcmp($a['name'], $b['name']));

        $freeRows = $freeSubs->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values()->toArray();

        return response()->json([
            'total_due'        => $totalDue,
            'total_paid'       => $totalPaid,
            'remaining'        => max(0, $totalDue - $totalPaid),
            'subscribers'      => $rows,
            'free_subscribers' => $freeRows,
        ]);
    }

    // GET /api/admin/broadband/packages
    public function packages()
    {
        $this->requirePerm('broadband', 'view');
        $list = DB::table('bb_subscribers')
            ->whereNotNull('package')->where('package', '!=', '')
            ->distinct()->orderBy('package')
            ->pluck('package');
        return response()->json(['packages' => $list]);
    }

    // GET /api/admin/broadband?kind=&q=&page=1&per_page=25
    public function index(Request $request, BroadbandFilter $filter)
    {
        $this->requirePerm('broadband', 'view');
        $q = DB::table('bb_subscribers as s')
               ->leftJoin('network_devices as nd', 'nd.id', '=', 's.network_device_id')
               ->select('s.*', 'nd.name as device_name');

        $filter->apply($q, $request);

        $total   = (clone $q)->count();
        $today   = date('Y-m-d');
        $active  = (clone $q)->where('s.active', 1)->where(function ($w) use ($today) {
            $w->whereNull('s.expires_on')->orWhere('s.expires_on', '>=', $today);
        })->count();
        $expired = (clone $q)->where('s.active', 1)->where('s.expires_on', '<', $today)->count();

        $perPage  = max(5, min(200, (int)($request->query('per_page', 25))));
        $page     = max(1, (int)($request->query('page', 1)));
        $lastPage = $total > 0 ? (int)ceil($total / $perPage) : 1;
        $page     = min($page, $lastPage);

        $rows = $q->orderBy('s.name')->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'rows'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => $lastPage,
            'active'    => $active,
            'expired'   => $expired,
        ]);
    }

    public function show(int $id)
    {
        $this->requirePerm('broadband', 'view');
        $sub = DB::table('bb_subscribers as s')
                  ->leftJoin('network_devices as nd', 'nd.id', '=', 's.network_device_id')
                  ->select('s.*', 'nd.name as device_name')
                  ->where('s.id', $id)->first();
        if (!$sub) return response()->json(['error' => 'غير موجود.'], 404);

        $payments = DB::table('bb_payments as p')
            ->leftJoin('payment_accounts as pa', 'pa.id', '=', 'p.pay_account_id')
            ->select('p.*', 'pa.name as pay_account_name')
            ->where('p.subscriber_id', $id)
            ->orderByDesc('p.day')->get();

        $credits = DB::table('bb_credits as c')
            ->leftJoin('payment_accounts as pa', 'pa.id', '=', 'c.pay_account_id')
            ->select('c.*', 'pa.name as pay_account_name')
            ->where('c.subscriber_id', $id)
            ->orderByDesc('c.day')->get();

        $charges = DB::table('bb_charges')
            ->where('subscriber_id', $id)
            ->orderByDesc('day')->get();

        $totalIn  = (float) $credits->sum('amount');
        $totalOut = (float) $charges->sum('amount');
        $balance  = (float)($sub->wallet_opening ?? 0) + $totalIn - $totalOut;

        return response()->json([
            'subscriber' => $sub,
            'payments'   => $payments,
            'credits'    => $credits,
            'charges'    => $charges,
            'wallet'     => [
                'opening'      => (float)($sub->wallet_opening ?? 0),
                'credit_limit' => (float)($sub->credit_limit   ?? 0),
                'total_in'     => $totalIn,
                'total_out'    => $totalOut,
                'balance'      => $balance,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $this->requirePerm('broadband', 'add');
        $request->validate(['name' => 'required|string|max:200']);
        $id = DB::table('bb_subscribers')->insertGetId([
            'name'            => $this->str($request->name),
            'phone'           => $this->str($request->phone ?? ''),
            'address'         => $this->str($request->address ?? ''),
            'username'        => $this->str($request->username ?? ''),
            'password'        => $this->str($request->password ?? ''),
            'package'         => $this->str($request->package ?? ''),
            'price'           => $this->num($request->price ?? 0),
            'kind'            => $this->str($request->kind ?? 'broadband'),
            'period'          => $this->str($request->period ?? 'month'),
            'start_date'      => $this->str($request->start_date ?? ''),
            'sub_start'       => $this->str($request->sub_start ?? $request->start_date ?? ''),
            'expires_on'      => $this->withEOD($this->str($request->expires_on ?? '')),
            'ip_address'      => $this->str($request->ip_address ?? ''),
            'router_name'     => $this->str($request->router_name ?? ''),
            'router_username' => $this->str($request->router_username ?? ''),
            'router_password' => $this->str($request->router_password ?? ''),
            'wifi_ssid'       => $this->str($request->wifi_ssid ?? ''),
            'wifi_password'   => $this->str($request->wifi_password ?? ''),
            'notes'            => $this->str($request->notes ?? ''),
            'network_device_id'=> $request->network_device_id ? (int)$request->network_device_id : null,
            'active'           => 1,
            'is_free'          => $request->is_free ? 1 : 0,
            'created_at'       => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $this->requirePerm('broadband', 'edit');
        $data = [];
        $strFields = ['name','phone','address','username','password','package','kind','period',
                      'start_date','sub_start','ip_address','router_name',
                      'router_username','router_password','wifi_ssid','wifi_password','notes'];
        foreach ($strFields as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('expires_on')) {
            $data['expires_on'] = $this->withEOD($this->str($request->expires_on ?? ''));
        }
        if ($request->has('price'))             $data['price']             = $this->num($request->price);
        if ($request->has('active'))            $data['active']            = $request->active ? 1 : 0;
        if ($request->has('is_free'))           $data['is_free']           = $request->is_free ? 1 : 0;
        if ($request->has('network_device_id')) $data['network_device_id'] = $request->network_device_id ? (int)$request->network_device_id : null;
        if ($request->has('wallet_opening'))    $data['wallet_opening']    = $this->num($request->wallet_opening);
        if ($request->has('credit_limit'))      $data['credit_limit']      = max(0, $this->num($request->credit_limit));
        DB::table('bb_subscribers')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroy(int $id)
    {
        $this->requirePerm('broadband', 'delete');
        DB::table('bb_payments')->where('subscriber_id', $id)->delete();
        DB::table('bb_credits')->where('subscriber_id', $id)->delete();
        DB::table('bb_charges')->where('subscriber_id', $id)->delete();
        DB::table('bb_subscribers')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function storePayment(Request $request, int $id)
    {
        $this->requirePerm('broadband', 'add');
        $request->validate(['amount' => 'required|numeric|min:0.01']);
        $sub = DB::table('bb_subscribers')->where('id', $id)->first();
        if (!$sub) return response()->json(['error' => 'غير موجود.'], 404);

        $months     = max(1, (int)($request->months ?? 1));
        $nowDay     = D::today();
        $curExpDate = $this->expDate($sub->expires_on ?? '');
        $prevExpDate = $curExpDate ?: $nowDay;
        $prevExp    = $this->withEOD($prevExpDate);

        // Determine period_start: day after current expiry if still active, else 1st of current month
        $defaultPeriodStart = ($curExpDate && $curExpDate >= $nowDay)
            ? Carbon::parse($curExpDate)->addDay()->format('Y-m-d')
            : date('Y-m-01');

        if ($request->input('period_start')) {
            $periodStart = $this->str($request->input('period_start'));
        } elseif ($request->input('for_month')) {
            $periodStart = $this->str($request->input('for_month')) . '-01';
        } else {
            $periodStart = $defaultPeriodStart;
        }

        $forMonth = substr($periodStart, 0, 7);
        $newExp   = $this->withEOD($this->calcPeriodEnd($periodStart, $months));

        $pid = DB::table('bb_payments')->insertGetId([
            'subscriber_id'  => $id,
            'amount'         => $this->num($request->amount),
            'method'         => $this->str($request->method ?? 'cash'),
            'months'         => $months,
            'period'         => $this->str($request->period ?? ($sub->period ?? 'month')),
            'prev_expires'   => $prevExp,
            'new_expires'    => $newExp,
            'day'            => $this->str($request->day ?? $nowDay),
            'for_month'      => $forMonth,
            'period_start'   => $periodStart,
            'note'           => $this->str($request->note ?? ''),
            'pay_account_id' => $request->pay_account_id ? (int)$request->pay_account_id : null,
            'sender_name'    => $this->str($request->sender_name ?? ''),
            'reference_no'   => $this->str($request->reference_no ?? ''),
            'receipt_path'   => null,
            'created_at'     => D::now(),
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $ext  = $file->getClientOriginalExtension();
            $name = 'bb-pay-' . $pid . '-' . time() . '.' . $ext;
            $file->move(public_path('uploads/bb-receipts'), $name);
            $receiptPath = rtrim(config('app.url'), '/') . '/uploads/bb-receipts/' . $name;
            DB::table('bb_payments')->where('id', $pid)->update(['receipt_path' => $receiptPath]);
        }

        $payAmt   = $this->num($request->amount);
        $payDay   = $this->str($request->day ?? $nowDay);
        $payNote  = $this->str($request->note ?? '');

        // Auto wallet credit (amount received — mirrors payment data)
        DB::table('bb_credits')->insert([
            'bb_payment_id'  => $pid,
            'subscriber_id'  => $id,
            'amount'         => $payAmt,
            'day'            => $payDay,
            'note'           => $payNote ?: 'دفعة اشتراك',
            'method'         => $this->str($request->method ?? 'cash'),
            'pay_account_id' => $request->pay_account_id ? (int)$request->pay_account_id : null,
            'sender_name'    => $this->str($request->sender_name ?? ''),
            'reference_no'   => $this->str($request->reference_no ?? ''),
            'receipt_path'   => $receiptPath,
            'created_at'     => D::now(),
        ]);

        // Auto wallet charge (subscription cost)
        $chargeAmt = round($months * (float)($sub->price ?? 0), 2);
        if ($chargeAmt > 0) {
            $chargeNote = $months > 1 ? "اشتراك {$months} أشهر" : ('اشتراك ' . substr($forMonth, 0, 7));
            DB::table('bb_charges')->insert([
                'bb_payment_id' => $pid,
                'subscriber_id' => $id,
                'amount'        => $chargeAmt,
                'day'           => $periodStart,
                'note'          => $chargeNote,
                'created_at'    => D::now(),
            ]);
        }

        $balanceDelta = $payAmt - ($months * ($sub->price ?? 0));
        DB::table('bb_subscribers')->where('id', $id)->update([
            'sub_start'  => $periodStart,
            'expires_on' => $newExp,
            'balance'    => DB::raw('balance + ' . number_format($balanceDelta, 4, '.', '')),
        ]);
        $newBalance = DB::table('bb_subscribers')->where('id', $id)->value('balance');
        return response()->json(['id' => $pid, 'expires_on' => $newExp, 'sub_start' => $periodStart, 'balance' => $newBalance]);
    }

    public function extend(Request $request, int $id)
    {
        $this->requirePerm('broadband', 'edit');
        $days = max(1, min(30, (int)($request->days ?? 3)));
        $sub  = DB::table('bb_subscribers')->where('id', $id)->first();
        if (!$sub) return response()->json(['error' => 'غير موجود.'], 404);

        $today    = D::today();
        $baseDate = $this->expDate($sub->expires_on ?? '');
        $baseDate = ($baseDate && $baseDate >= $today) ? $baseDate : $today;
        $newExp   = $this->withEOD(D::addDays($baseDate, $days));

        DB::table('bb_subscribers')->where('id', $id)->update(['expires_on' => $newExp]);
        return response()->json(['expires_on' => $newExp]);
    }

    public function adjustBalance(Request $request, int $id)
    {
        $this->requirePerm('broadband', 'edit');
        $sub = DB::table('bb_subscribers')->where('id', $id)->first();
        if (!$sub) return response()->json(['error' => 'غير موجود.'], 404);
        $balance = $this->num($request->balance ?? 0);
        DB::table('bb_subscribers')->where('id', $id)->update(['balance' => $balance]);
        return response()->json(['ok' => true, 'balance' => $balance]);
    }

    public function updatePayment(Request $request, int $id)
    {
        $this->requirePerm('broadband', 'edit');
        $p = DB::table('bb_payments')->where('id', $id)->first();
        if (!$p) return response()->json(['error' => 'غير موجود.'], 404);

        $sub        = DB::table('bb_subscribers')->where('id', $p->subscriber_id)->first();
        $newAmount  = $this->num($request->amount ?? $p->amount);
        $newMonths  = max(1, (int)($request->months ?? $p->months));

        if ($request->input('period_start')) {
            $newPeriodStart = $this->str($request->input('period_start'));
        } elseif ($request->input('for_month')) {
            $newPeriodStart = $this->str($request->input('for_month')) . '-01';
        } else {
            $newPeriodStart = $p->period_start ?: (($p->for_month ?: date('Y-m')) . '-01');
        }

        $newForMonth = substr($newPeriodStart, 0, 7);
        $newExpires  = $this->withEOD($this->calcPeriodEnd($newPeriodStart, $newMonths));

        $data = [
            'amount'         => $newAmount,
            'months'         => $newMonths,
            'new_expires'    => $newExpires,
            'day'            => $this->str($request->input('day')    ?? $p->day),
            'note'           => $this->str($request->input('note')   ?? $p->note   ?? ''),
            'method'         => $this->str($request->input('method') ?? $p->method),
            'pay_account_id' => $request->exists('pay_account_id')
                                    ? ($request->input('pay_account_id') ? (int)$request->input('pay_account_id') : null)
                                    : $p->pay_account_id,
            'sender_name'    => $this->str($request->input('sender_name') ?? $p->sender_name ?? ''),
            'reference_no'   => $this->str($request->input('reference_no') ?? $p->reference_no ?? ''),
            'for_month'      => $newForMonth,
            'period_start'   => $newPeriodStart,
        ];

        // Handle receipt: new upload replaces old, or explicit removal
        if ($request->hasFile('receipt')) {
            if ($p->receipt_path) {
                @unlink(public_path('uploads/bb-receipts/' . basename($p->receipt_path)));
            }
            $file = $request->file('receipt');
            $ext  = $file->getClientOriginalExtension();
            $name = 'bb-pay-' . $id . '-' . time() . '.' . $ext;
            $file->move(public_path('uploads/bb-receipts'), $name);
            $data['receipt_path'] = rtrim(config('app.url'), '/') . '/uploads/bb-receipts/' . $name;
        } elseif ($request->input('remove_receipt')) {
            if ($p->receipt_path) {
                @unlink(public_path('uploads/bb-receipts/' . basename($p->receipt_path)));
            }
            $data['receipt_path'] = null;
        }

        DB::table('bb_payments')->where('id', $id)->update($data);

        // Sync linked wallet credit (all payment fields)
        $creditUpdate = [
            'amount'         => $newAmount,
            'day'            => $data['day'],
            'note'           => $data['note'] ?: 'دفعة اشتراك',
            'method'         => $data['method'],
            'pay_account_id' => $data['pay_account_id'],
            'sender_name'    => $data['sender_name'],
            'reference_no'   => $data['reference_no'],
        ];
        if (array_key_exists('receipt_path', $data)) {
            $creditUpdate['receipt_path'] = $data['receipt_path'];
        }
        DB::table('bb_credits')->where('bb_payment_id', $id)->update($creditUpdate);
        $newChargeAmt = $sub ? round($newMonths * (float)($sub->price ?? 0), 2) : 0;
        if ($newChargeAmt > 0) {
            $chargeNote = $newMonths > 1 ? "اشتراك {$newMonths} أشهر" : ('اشتراك ' . substr($newForMonth, 0, 7));
            if (DB::table('bb_charges')->where('bb_payment_id', $id)->exists()) {
                DB::table('bb_charges')->where('bb_payment_id', $id)->update([
                    'amount' => $newChargeAmt,
                    'day'    => $newPeriodStart,
                    'note'   => $chargeNote,
                ]);
            }
        }

        // Adjust subscriber balance and expires_on
        if ($sub) {
            $oldDelta  = $p->amount - ($p->months * ($sub->price ?? 0));
            $newDelta  = $newAmount - ($newMonths * ($sub->price ?? 0));
            $netDelta  = $newDelta - $oldDelta;
            $subUpdate = ['balance' => DB::raw('balance + ' . number_format($netDelta, 4, '.', ''))];
            if ($sub->expires_on === $p->new_expires) {
                $subUpdate['expires_on'] = $newExpires;
                $subUpdate['sub_start']  = $newPeriodStart;
            }
            DB::table('bb_subscribers')->where('id', $p->subscriber_id)->update($subUpdate);
        }

        return response()->json(['ok' => true]);
    }

    public function destroyPayment(int $id)
    {
        $this->requirePerm('broadband', 'delete');
        $p = DB::table('bb_payments')->where('id', $id)->first();
        if (!$p) return response()->json(['error' => 'غير موجود.'], 404);

        $sub = DB::table('bb_subscribers')->where('id', $p->subscriber_id)->first();
        if ($sub) {
            $balanceDelta = $p->amount - ($p->months * ($sub->price ?? 0));
            $updates = ['balance' => DB::raw('balance - ' . number_format($balanceDelta, 4, '.', ''))];
            if ($sub->expires_on === $p->new_expires) {
                $updates['expires_on'] = $p->prev_expires;
            }
            DB::table('bb_subscribers')->where('id', $p->subscriber_id)->update($updates);
        }

        if ($p->receipt_path) {
            @unlink(public_path('uploads/bb-receipts/' . basename($p->receipt_path)));
        }

        DB::table('bb_payments')->where('id', $id)->delete();
        DB::table('bb_credits')->where('bb_payment_id', $id)->delete();
        DB::table('bb_charges')->where('bb_payment_id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // Router credentials
    public function credentials()
    {
        $this->requirePerm('broadband', 'view');
        return response()->json(['rows' => DB::table('router_credentials')->orderBy('name')->get()]);
    }

    public function storeCredential(Request $request)
    {
        $this->requirePerm('broadband', 'add');
        $request->validate(['name' => 'required|string|max:200']);
        $id = DB::table('router_credentials')->insertGetId([
            'name'       => $this->str($request->name),
            'ip'         => $this->str($request->ip ?? ''),
            'username'   => $this->str($request->username ?? ''),
            'password'   => $this->str($request->password ?? ''),
            'notes'      => $this->str($request->notes ?? ''),
            'created_at' => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function updateCredential(Request $request, int $id)
    {
        $this->requirePerm('broadband', 'edit');
        $data = [];
        foreach (['name','ip','username','password','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        DB::table('router_credentials')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroyCredential(int $id)
    {
        $this->requirePerm('broadband', 'delete');
        DB::table('router_credentials')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // Wallet credits (money received)
    public function storeCredit(Request $request, int $id)
    {
        $this->requirePerm('broadband', 'add');
        $request->validate(['amount' => 'required|numeric|min:0.01']);
        $cid = DB::table('bb_credits')->insertGetId([
            'subscriber_id'  => $id,
            'amount'         => $this->num($request->amount),
            'day'            => $this->str($request->day ?? D::today()),
            'note'           => $this->str($request->note ?? ''),
            'method'         => $this->str($request->method ?? 'cash'),
            'pay_account_id' => $request->pay_account_id ? (int)$request->pay_account_id : null,
            'sender_name'    => $this->str($request->sender_name ?? ''),
            'reference_no'   => $this->str($request->reference_no ?? ''),
            'receipt_path'   => null,
            'created_at'     => D::now(),
        ]);
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $ext  = $file->getClientOriginalExtension();
            $name = 'bb-credit-' . $cid . '-' . time() . '.' . $ext;
            $file->move(public_path('uploads/bb-receipts'), $name);
            $url = rtrim(config('app.url'), '/') . '/uploads/bb-receipts/' . $name;
            DB::table('bb_credits')->where('id', $cid)->update(['receipt_path' => $url]);
        }
        return response()->json(['id' => $cid]);
    }

    public function destroyCredit(int $id)
    {
        $this->requirePerm('broadband', 'delete');
        $c = DB::table('bb_credits')->where('id', $id)->first();
        // Only delete the file if this credit is NOT linked to a payment (payment owns the file)
        if ($c && $c->receipt_path && !$c->bb_payment_id) {
            @unlink(public_path('uploads/bb-receipts/' . basename($c->receipt_path)));
        }
        DB::table('bb_credits')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // Wallet charges (subscription deductions)
    public function storeCharge(Request $request, int $id)
    {
        $this->requirePerm('broadband', 'add');
        $request->validate(['amount' => 'required|numeric|min:0.01']);
        $cid = DB::table('bb_charges')->insertGetId([
            'subscriber_id' => $id,
            'amount'        => $this->num($request->amount),
            'day'           => $this->str($request->day ?? D::today()),
            'note'          => $this->str($request->note ?? ''),
            'created_at'    => D::now(),
        ]);
        return response()->json(['id' => $cid]);
    }

    public function destroyCharge(int $id)
    {
        $this->requirePerm('broadband', 'delete');
        DB::table('bb_charges')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
