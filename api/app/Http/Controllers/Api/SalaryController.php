<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use App\Helpers\SettingsHelper;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalaryController extends BaseApiController
{
    public function __construct(private TelegramService $telegram) {}

    private function notifyFinance(string $text): void
    {
        $s      = DB::table('settings')->pluck('value', 'key');
        $token  = $s['telegram_bot_token']       ?? '';
        $chatId = $s['telegram_finance_chat_id'] ?? '';
        if (!$token || !$chatId) return;
        if (($s['tg_finance_enabled'] ?? '1') === '0') return;
        $this->telegram->send($token, $chatId, $text);
    }
    // Pay period of a request: 'weekly' (default) or 'monthly'.
    private function periodOf(?string $p): string
    {
        return $p === 'monthly' ? 'monthly' : 'weekly';
    }

    // Period key: week start date (YYYY-MM-DD) for weekly, YYYY-MM for monthly.
    private function keyFor(string $period, ?string $key): ?string
    {
        if ($key === null || $key === '') {
            return $period === 'weekly' ? D::weekOf(D::today()) : D::monthOf();
        }
        $valid = $period === 'weekly' ? D::isDay($key) : D::isMonth($key);
        return $valid ? $key : null;
    }

    // GET /api/admin/salaries?period=weekly|monthly&month=<period key>
    public function index(Request $request)
    {
        $this->requirePerm('salaries', 'view');
        $period = $this->periodOf($request->query('period'));
        $month  = $this->keyFor($period, $request->query('month'));
        if ($month === null) return response()->json(['error' => 'الفترة غير صحيحة.'], 422);

        $rows = DB::table('salaries as s')
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->where('s.period', $period)
            ->where('s.month', $month)
            ->select('s.*', 'u.name', 'u.job_title')
            ->orderBy('u.name')
            ->get();

        return response()->json(['rows' => $rows, 'month' => $month, 'period' => $period]);
    }

    // GET /api/admin/salaries/suggest?user_id=&period=weekly|monthly&month=<period key>
    public function suggest(Request $request)
    {
        $this->requirePerm('salaries', 'view');
        $uid    = (int)$request->query('user_id');
        $period = $this->periodOf($request->query('period'));
        $month  = $this->keyFor($period, $request->query('month'));
        if ($month === null) return response()->json(['error' => 'الفترة غير صحيحة.'], 422);
        $cfg    = SettingsHelper::get();

        $user = DB::table('users')->where('id', $uid)->first();
        if (!$user) return response()->json(['error' => 'موظف غير موجود.'], 404);

        $overtimeQ = DB::table('overtime')
            ->where('user_id', $uid)
            ->where('status', 'approved');
        if ($period === 'weekly') {
            $overtimeQ->whereBetween('day', [$month, D::addDays($month, 6)]);
        } else {
            $overtimeQ->where('day', 'like', "$month%");
        }
        $overtimeRows = $overtimeQ->get();

        $overtimeHours = $overtimeRows->sum('hours');
        $overtimeRate  = $cfg['overtime_rate'] ?? 12;
        $overtimePay   = round($overtimeHours * $overtimeRate, 2);

        $advances = DB::table('money_requests')
            ->where('user_id', $uid)
            ->where('status', 'approved')
            ->where('repaid', 0)
            ->where('type', 'advance')
            ->get(['id', 'amount', 'reason', 'created_at']);

        $advancesTotal = $advances->sum('amount');

        $already = DB::table('salaries')
            ->where('user_id', $uid)
            ->where('period', $period)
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
        $this->requirePerm('salaries', 'add');
        $request->validate([
            'user_id'        => 'required|integer',
            'month'          => 'required|string',
            'period'         => 'nullable|in:weekly,monthly',
            'net'            => 'required|numeric',
            'pay_account_id' => 'nullable|integer',
            'transfer_ref'     => 'nullable|string|max:200',
            'transfer_account' => 'nullable|string|max:200',
            'transfer_note'    => 'nullable|string|max:500',
        ]);

        // A request without `period` is an older client: month-keyed salary.
        $period = $request->period === 'weekly' ? 'weekly' : 'monthly';
        $key    = $this->keyFor($period, $this->str($request->month));
        if ($key === null) return response()->json(['error' => 'الفترة غير صحيحة.'], 422);

        $now          = D::now();
        $payAccountId = $this->num($request->input('pay_account_id')) ?: null;

        $method = 'cash';
        if ($payAccountId) {
            $acc    = DB::table('payment_accounts')->where('id', $payAccountId)->value('type');
            $method = $acc ?: 'bank';
        }

        $transferRef     = $payAccountId ? $this->str($request->transfer_ref     ?? '') : null;
        $transferAccount = $payAccountId ? $this->str($request->transfer_account ?? '') : null;
        $transferNote    = $payAccountId ? $this->str($request->transfer_note    ?? '') : null;

        $id  = DB::table('salaries')->insertGetId([
            'user_id'        => (int)$request->user_id,
            'month'          => $key,
            'period'         => $period,
            'base'           => $this->num($request->base ?? 0),
            'overtime_hours' => $this->num($request->overtime_hours ?? 0),
            'overtime_pay'   => $this->num($request->overtime_pay ?? 0),
            'bonus'          => $this->num($request->bonus ?? 0),
            'deductions'     => $this->num($request->deductions ?? 0),
            'net'            => $this->num($request->net),
            'method'         => $method,
            'pay_account_id' => $payAccountId,
            'transfer_ref'     => $transferRef     ?: null,
            'transfer_account' => $transferAccount ?: null,
            'transfer_note'    => $transferNote    ?: null,
            'note'           => $this->str($request->note ?? ''),
            'paid_at'        => $now,
            'received_at'    => null,
        ]);

        if ($request->advance_ids) {
            DB::table('money_requests')
                ->whereIn('id', (array)$request->advance_ids)
                ->update(['repaid' => 1, 'repaid_at' => $now]);
        }

        $emp = DB::table('users')->where('id', (int)$request->user_id)->first();
        $this->notifyFinance(
            "💵 صرف راتب\n👤 " . ($emp->name ?? '') .
            "\n📅 " . ($period === 'weekly' ? 'أسبوع ' : '') . $key .
            "\n💰 " . number_format($this->num($request->net), 0) . " ₪"
        );

        return response()->json(['id' => $id]);
    }

    // DELETE /api/admin/salaries/:id
    public function destroy(int $id)
    {
        $this->requirePerm('salaries', 'delete');
        DB::table('salaries')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
