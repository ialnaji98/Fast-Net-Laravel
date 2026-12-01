<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentAccountController extends BaseApiController
{
    public function index()
    {
        $this->requirePerm('finance', 'view');
        return response()->json(['rows' => DB::table('payment_accounts')->orderBy('name')->get()]);
    }

    public function transactions(int $id)
    {
        $this->requirePerm('finance', 'view');
        $rows = DB::table('payment_account_transactions')
            ->where('account_id', $id)
            ->orderByDesc('day')
            ->get();
        return response()->json(['rows' => $rows]);
    }

    public function store(Request $request)
    {
        $this->requirePerm('finance', 'add');
        $request->validate(['name' => 'required|string|max:200']);
        $bank = $this->str($request->input('bank', ''));
        $id   = DB::table('payment_accounts')->insertGetId([
            'name'           => $this->str($request->name),
            'type'           => $bank ? 'bank' : 'jawwal',
            'account_number' => $this->str($request->input('account_number', '')),
            'holder_name'    => $this->str($request->input('holder_name', '')),
            'bank'           => $bank,
            'account_type'   => $this->str($request->input('account_type', '')),
            'notes'          => $this->str($request->input('notes', '')),
            'created_at'     => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $this->requirePerm('finance', 'edit');
        $data = [];
        foreach (['name','account_number','holder_name','bank','account_type','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->input($f, ''));
        }
        // Auto-derive type from bank field when bank is being updated
        if ($request->has('bank')) {
            $data['type'] = $this->str($request->input('bank', '')) ? 'bank' : 'jawwal';
        }
        DB::table('payment_accounts')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroy(int $id)
    {
        $this->requirePerm('finance', 'delete');
        DB::table('payment_accounts')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
