<?php

namespace App\Http\Controllers\Api;

use App\Filters\MoneyFilter;
use App\Helpers\DateHelper as D;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MoneyController extends BaseApiController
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
    // GET /api/me/money
    public function myMoney(Request $request)
    {
        $uid      = $request->user()->id;
        $requests = DB::table('money_requests as m')
            ->leftJoin('payment_accounts as pa', 'pa.id', '=', 'm.pay_account_id')
            ->where('m.user_id', $uid)
            ->select('m.*', 'pa.name as account_name', 'pa.bank as account_bank', 'pa.type as account_type')
            ->orderByDesc('m.created_at')
            ->get();
        $salaries = DB::table('salaries')->where('user_id', $uid)->orderByDesc('paid_at')->get();

        // Advances deducted from each salary: they are marked repaid at the exact
        // moment the salary is paid (repaid_at == paid_at).
        $repaid = DB::table('money_requests')
            ->where('user_id', $uid)
            ->where('type', 'advance')
            ->where('repaid', 1)
            ->get(['reason', 'amount', 'day', 'repaid_at']);
        $salaries->each(fn($s) => $s->advances = $repaid->where('repaid_at', $s->paid_at)->values());

        $advances = DB::table('money_requests')
            ->where('user_id', $uid)
            ->where('status', 'approved')
            ->where('repaid', 0)
            ->where('type', 'advance')
            ->sum('amount');

        return response()->json([
            'requests' => $requests,
            'salaries' => $salaries,
            'advances' => $advances,
        ]);
    }

    // POST /api/money  (employee submits request)
    public function store(Request $request)
    {
        $request->validate([
            'amount'   => 'required|numeric|min:1',
            'reason'   => 'required|string|max:500',
            'day'      => 'required|string|max:10',
            'category' => 'sometimes|nullable|string|max:100',
            'paid_to'  => 'sometimes|nullable|string|max:200',
            'type'     => 'sometimes|in:advance,expense',
        ]);

        $uid = $request->user()->id;
        $id = DB::table('money_requests')->insertGetId([
            'user_id'    => $uid,
            'amount'     => $this->num($request->amount),
            'reason'     => $this->str($request->reason),
            'day'        => $this->str($request->input('day', '')),
            'category'   => $this->str($request->input('category', 'أخرى')),
            'paid_to'    => $this->str($request->input('paid_to', '')),
            'type'       => $request->input('type', 'expense'),
            'status'     => 'pending',
            'repaid'     => 0,
            'created_at' => D::now(),
        ]);

        $emp       = DB::table('users')->where('id', $uid)->first();
        $typeLabel = $request->input('type', 'expense') === 'advance' ? 'سلفة شخصية' : 'عهدة شركة';
        $this->notifyFinance(
            "💰 طلب {$typeLabel} جديد\n👤 " . ($emp->name ?? '') .
            "\n💵 " . number_format($this->num($request->amount), 0) . " ₪" .
            "\n📝 " . $this->str($request->reason)
        );

        return response()->json(['id' => $id]);
    }

    // PUT /api/money/:id  (employee edits their own pending request)
    public function update(Request $request, int $id)
    {
        $uid = $request->user()->id;
        $row = DB::table('money_requests')->where('id', $id)->where('user_id', $uid)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);
        if ($row->status !== 'pending') return response()->json(['error' => 'لا يمكن تعديل طلب محسوم.'], 422);

        $request->validate([
            'amount'   => 'required|numeric|min:1',
            'reason'   => 'required|string|max:500',
            'day'      => 'required|string|max:10',
            'category' => 'sometimes|nullable|string|max:100',
            'paid_to'  => 'sometimes|nullable|string|max:200',
            'type'     => 'sometimes|in:advance,expense',
        ]);

        $upd = [
            'amount'   => $this->num($request->amount),
            'reason'   => $this->str($request->reason),
            'day'      => $this->str($request->input('day', '')),
            'category' => $this->str($request->input('category', 'أخرى')),
            'paid_to'  => $this->str($request->input('paid_to', '')),
        ];
        if ($request->has('type')) $upd['type'] = $request->input('type');
        DB::table('money_requests')->where('id', $id)->update($upd);

        return response()->json(['ok' => true]);
    }

    // DELETE /api/money/:id
    public function destroy(Request $request, int $id)
    {
        $uid = $request->user()->id;
        $row = DB::table('money_requests')->where('id', $id)->where('user_id', $uid)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);
        if ($row->status !== 'pending') return response()->json(['error' => 'لا يمكن إلغاء طلب محسوم.'], 422);

        DB::table('money_requests')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // POST /api/salaries/:id/received
    public function markReceived(Request $request, int $id)
    {
        $uid = $request->user()->id;
        $row = DB::table('salaries')->where('id', $id)->where('user_id', $uid)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);
        DB::table('salaries')->where('id', $id)->update(['received_at' => D::now()]);
        return response()->json(['ok' => true]);
    }

    // GET /api/admin/money?status=
    public function index(Request $request, MoneyFilter $filter)
    {
        $this->requirePerm('finance', 'view');
        $q = DB::table('money_requests as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->leftJoin('payment_accounts as pa', 'pa.id', '=', 'm.pay_account_id')
            ->select(
                'm.*',
                'u.name',
                'pa.name as account_name',
                'pa.bank as account_bank',
                'pa.type as account_type'
            );

        $filter->apply($q, $request);

        return response()->json(['rows' => $q->orderByDesc('m.created_at')->get()]);
    }

    // POST /api/admin/money/:id/decide  (approve = settle)
    public function decide(Request $request, int $id)
    {
        $this->requirePerm('finance', 'edit');
        $request->validate(['status' => 'required|in:approved,rejected']);

        $row = DB::table('money_requests')->where('id', $id)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);

        $now          = D::now();
        $payAccountId = $request->status === 'approved'
            ? ($this->num($request->input('pay_account_id')) ?: null)
            : null;

        $data = [
            'status'           => $request->status,
            'admin_note'       => $this->str($request->input('note', '')),
            'decided_at'       => $now,
            'pay_account_id'   => $payAccountId,
            'transfer_ref'     => $payAccountId ? ($this->str($request->input('transfer_ref',     '')) ?: null) : null,
            'transfer_account' => $payAccountId ? ($this->str($request->input('transfer_account', '')) ?: null) : null,
            'transfer_note'    => $payAccountId ? ($this->str($request->input('transfer_note',    '')) ?: null) : null,
        ];

        DB::table('money_requests')->where('id', $id)->update($data);

        if ($request->status === 'approved' && ($row->type ?? 'expense') !== 'advance') {
            $method = 'cash';
            if ($payAccountId) {
                $acc    = DB::table('payment_accounts')->where('id', $payAccountId)->value('type');
                $method = $acc ?: 'bank';
            }

            DB::table('expenses')->insert([
                'day'            => $row->day ?: date('Y-m-d'),
                'category'       => $row->category ?: 'أخرى',
                'amount'         => $row->amount,
                'method'         => $method,
                'pay_account_id' => $payAccountId,
                'paid_to'        => $row->paid_to ?: '',
                'note'           => $row->reason ?: '',
                'user_id'        => $row->user_id,
                'sender_name'    => '',
                'reference_no'   => '',
                'receipt_path'   => '',
                'created_at'     => $now,
            ]);
        }

        $emp    = DB::table('users')->where('id', $row->user_id)->first();
        $emoji  = $request->status === 'approved' ? '✅' : '❌';
        $label  = $request->status === 'approved' ? 'اعتماد سلفة' : 'رفض سلفة';
        $this->notifyFinance(
            "{$emoji} {$label}\n👤 " . ($emp->name ?? '') .
            "\n💵 " . number_format((float)$row->amount, 0) . " ₪"
        );

        return response()->json(['ok' => true]);
    }

    // PUT /api/admin/money/:id  (admin edits any pending request)
    public function updateAdmin(Request $request, int $id)
    {
        $this->requirePerm('finance', 'edit');
        $row = DB::table('money_requests')->where('id', $id)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);

        $request->validate([
            'user_id'  => 'sometimes|integer',
            'amount'   => 'required|numeric|min:1',
            'reason'   => 'required|string|max:500',
            'day'      => 'required|string|max:10',
            'category' => 'sometimes|nullable|string|max:100',
            'paid_to'  => 'sometimes|nullable|string|max:200',
            'type'     => 'sometimes|in:advance,expense',
        ]);

        $payAccountId = $request->has('pay_account_id')
            ? ($this->num($request->input('pay_account_id')) ?: null)
            : ($row->pay_account_id ?? null);

        $data = [
            'amount'           => $this->num($request->amount),
            'reason'           => $this->str($request->reason),
            'day'              => $this->str($request->input('day', '')),
            'category'         => $this->str($request->input('category', 'أخرى')),
            'paid_to'          => $this->str($request->input('paid_to', '')),
            'pay_account_id'   => $payAccountId,
            'transfer_ref'     => $payAccountId ? ($this->str($request->input('transfer_ref',     '')) ?: null) : null,
            'transfer_account' => $payAccountId ? ($this->str($request->input('transfer_account', '')) ?: null) : null,
            'transfer_note'    => $payAccountId ? ($this->str($request->input('transfer_note',    '')) ?: null) : null,
        ];
        if ($request->has('user_id')) {
            $data['user_id'] = (int)$request->input('user_id');
        }
        if ($request->has('type')) {
            $data['type'] = $request->input('type');
        }

        DB::table('money_requests')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/money/:id
    public function destroyAdmin(int $id)
    {
        $this->requirePerm('finance', 'delete');
        $row = DB::table('money_requests')->where('id', $id)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);
        DB::table('money_requests')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/money  (admin records advance directly)
    public function storeAdmin(Request $request)
    {
        $this->requirePerm('finance', 'add');
        $request->validate([
            'user_id'  => 'required|integer',
            'amount'   => 'required|numeric|min:1',
            'reason'   => 'required|string|max:500',
            'day'      => 'required|string|max:10',
            'category' => 'sometimes|nullable|string|max:100',
            'paid_to'  => 'sometimes|nullable|string|max:200',
            'pay_account_id' => 'nullable|integer',
            'type'     => 'sometimes|in:advance,expense',
        ]);

        $now          = D::now();
        $payAccountId = $this->num($request->input('pay_account_id')) ?: null;
        $amount       = $this->num($request->amount);
        $day          = $this->str($request->input('day', ''));
        $category     = $this->str($request->input('category', 'أخرى'));
        $paidTo       = $this->str($request->input('paid_to', ''));
        $reason       = $this->str($request->reason);
        $userId       = (int)$request->user_id;
        $type         = $request->input('type', 'expense');

        $id = DB::table('money_requests')->insertGetId([
            'user_id'          => $userId,
            'amount'           => $amount,
            'reason'           => $reason,
            'day'              => $day,
            'category'         => $category,
            'paid_to'          => $paidTo,
            'type'             => $type,
            'pay_account_id'   => $payAccountId,
            'transfer_ref'     => $payAccountId ? ($this->str($request->input('transfer_ref',     '')) ?: null) : null,
            'transfer_account' => $payAccountId ? ($this->str($request->input('transfer_account', '')) ?: null) : null,
            'transfer_note'    => $payAccountId ? ($this->str($request->input('transfer_note',    '')) ?: null) : null,
            'status'           => 'approved',
            'repaid'           => 0,
            'created_at'       => $now,
            'decided_at'       => $now,
        ]);

        if ($type !== 'advance') {
            $method = 'cash';
            if ($payAccountId) {
                $acc    = DB::table('payment_accounts')->where('id', $payAccountId)->value('type');
                $method = $acc ?: 'bank';
            }

            DB::table('expenses')->insert([
                'day'            => $day ?: date('Y-m-d'),
                'category'       => $category,
                'amount'         => $amount,
                'method'         => $method,
                'pay_account_id' => $payAccountId,
                'paid_to'        => $paidTo,
                'note'           => $reason,
                'user_id'        => $userId,
                'sender_name'    => '',
                'reference_no'   => '',
                'receipt_path'   => '',
                'created_at'     => $now,
            ]);
        }

        $emp      = DB::table('users')->where('id', $userId)->first();
        $typeLabel = $type === 'advance' ? 'سلفة شخصية' : 'عهدة شركة';
        $this->notifyFinance(
            "💰 {$typeLabel} مسجّلة\n👤 " . ($emp->name ?? '') .
            "\n💵 " . number_format($amount, 0) . " ₪" .
            "\n📝 " . $reason
        );

        return response()->json(['id' => $id]);
    }
}
