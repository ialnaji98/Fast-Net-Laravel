<?php

namespace App\Http\Controllers\Api;

use App\Filters\ExpenseFilter;
use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseController extends BaseApiController
{
    // GET /api/admin/expenses?from=&to=&q=
    public function index(Request $request, ExpenseFilter $filter)
    {
        $this->requirePerm('expenses', 'view');
        $q = DB::table('expenses as e')
            ->leftJoin('payment_accounts as pa', 'pa.id', '=', 'e.pay_account_id')
            ->select(
                'e.*',
                'pa.name as account_name',
                'pa.type as account_type',
                'pa.bank as account_bank'
            );

        $filter->apply($q, $request);

        return response()->json(['rows' => $q->orderByDesc('e.day')->orderByDesc('e.id')->get()]);
    }

    // POST /api/admin/expenses
    public function store(Request $request)
    {
        $this->requirePerm('expenses', 'add');
        $request->validate(['amount' => 'required|numeric', 'day' => 'required|string']);

        $payAccountId = $this->num($request->input('pay_account_id')) ?: null;
        $method       = $payAccountId
            ? (DB::table('payment_accounts')->where('id', $payAccountId)->value('type') ?: 'transfer')
            : 'cash';
        $receiptPath  = $this->handleReceipt($request);

        $id = DB::table('expenses')->insertGetId([
            'note'          => $this->str($request->input('note', '')),
            'amount'        => $this->num($request->input('amount')),
            'day'           => $this->str($request->input('day')),
            'category'      => $this->str($request->input('category', 'أخرى')),
            'paid_to'       => $this->str($request->input('paid_to', '')),
            'method'        => $method,
            'pay_account_id'=> $payAccountId,
            'sender_name'   => $this->str($request->input('sender_name', '')),
            'reference_no'  => $this->str($request->input('reference_no', '')),
            'receipt_path'  => $receiptPath,
            'user_id'       => $request->user()->id,
            'created_at'    => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    // PUT /api/admin/expenses/{id}  (or POST + _method=PUT when uploading file)
    public function update(Request $request, int $id)
    {
        $this->requirePerm('expenses', 'edit');
        $row = DB::table('expenses')->where('id', $id)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);

        $payAccountId = $request->has('pay_account_id')
            ? ($this->num($request->input('pay_account_id')) ?: null)
            : ($row->pay_account_id ?? null);
        $method      = $payAccountId
            ? (DB::table('payment_accounts')->where('id', $payAccountId)->value('type') ?: 'transfer')
            : 'cash';
        $receiptPath = $this->handleReceipt($request) ?: ($row->receipt_path ?? '');

        $data = [
            'method'         => $method,
            'pay_account_id' => $payAccountId,
            'sender_name'    => $this->str($request->input('sender_name', $row->sender_name ?? '')),
            'reference_no'   => $this->str($request->input('reference_no', $row->reference_no ?? '')),
            'receipt_path'   => $receiptPath,
        ];
        foreach (['note', 'day', 'category', 'paid_to'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->input($f, ''));
        }
        if ($request->has('amount')) $data['amount'] = $this->num($request->input('amount'));

        DB::table('expenses')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/expenses/{id}/reverse
    public function reverse(Request $request, int $id)
    {
        $this->requirePerm('expenses', 'delete');
        $row = DB::table('expenses')->where('id', $id)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);
        if ($row->amount < 0) return response()->json(['error' => 'هذا القيد عكسي بالفعل.'], 422);

        $newId = DB::table('expenses')->insertGetId([
            'day'            => $row->day,
            'category'       => $row->category,
            'amount'         => -$row->amount,
            'method'         => $row->method,
            'pay_account_id' => $row->pay_account_id,
            'paid_to'        => $row->paid_to,
            'note'           => 'قيد عكسي: ' . $row->note,
            'user_id'        => $row->user_id,
            'sender_name'    => '',
            'reference_no'   => '',
            'receipt_path'   => '',
            'created_at'     => D::now(),
        ]);

        return response()->json(['id' => $newId]);
    }

    // DELETE /api/admin/expenses/{id}
    public function destroy(int $id)
    {
        $this->requirePerm('expenses', 'delete');
        $row = DB::table('expenses')->where('id', $id)->first();
        if ($row && !empty($row->receipt_path)) {
            $full = public_path($row->receipt_path);
            if (file_exists($full)) @unlink($full);
        }
        DB::table('expenses')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    private function handleReceipt(Request $request): string
    {
        if (!$request->hasFile('receipt')) return '';
        $file = $request->file('receipt');
        $dir  = public_path('uploads/expense-receipts');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $name = uniqid('rcpt_') . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $name);
        return 'uploads/expense-receipts/' . $name;
    }
}
