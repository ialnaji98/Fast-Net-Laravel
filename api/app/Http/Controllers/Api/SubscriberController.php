<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriberController extends BaseApiController
{
    public function index()
    {
        $this->requireAdmin();
        $rows = DB::table('subscribers')
            ->orderBy('name')
            ->get();
        return response()->json(['rows' => $rows]);
    }

    public function show(int $id)
    {
        $this->requireAdmin();
        $sub = DB::table('subscribers')->where('id', $id)->first();
        if (!$sub) return response()->json(['error' => 'غير موجود.'], 404);
        $payments = DB::table('subscriber_payments')->where('subscriber_id', $id)->orderByDesc('day')->get();
        return response()->json(['subscriber' => $sub, 'payments' => $payments]);
    }

    public function store(Request $request)
    {
        $this->requireAdmin();
        $request->validate(['name' => 'required|string|max:200']);
        $now = D::now();
        $id  = DB::table('subscribers')->insertGetId([
            'name'          => $this->str($request->name),
            'phone'         => $this->str($request->phone ?? ''),
            'username'      => $this->str($request->username ?? ''),
            'password'      => $this->str($request->password ?? ''),
            'package'       => $this->str($request->package ?? ''),
            'price'         => $this->num($request->price ?? 0),
            'active'        => 1,
            'notes'         => $this->str($request->notes ?? ''),
            'created_at'    => $now,
        ]);
        return response()->json(['id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $this->requireAdmin();
        $data = [];
        foreach (['name','phone','username','password','package','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('price'))  $data['price']  = $this->num($request->price);
        if ($request->has('active')) $data['active'] = $request->active ? 1 : 0;
        DB::table('subscribers')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroy(int $id)
    {
        $this->requireAdmin();
        DB::table('subscriber_payments')->where('subscriber_id', $id)->delete();
        DB::table('subscribers')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function storePayment(Request $request, int $id)
    {
        $this->requireAdmin();
        $request->validate(['amount' => 'required|numeric|min:0.01']);
        $pid = DB::table('subscriber_payments')->insertGetId([
            'subscriber_id' => $id,
            'amount'        => $this->num($request->amount),
            'method'        => $this->str($request->method ?? 'cash'),
            'day'           => $this->str($request->day ?? D::today()),
            'note'          => $this->str($request->note ?? ''),
            'created_at'    => D::now(),
        ]);
        return response()->json(['id' => $pid]);
    }

    public function destroyPayment(int $id)
    {
        $this->requireAdmin();
        DB::table('subscriber_payments')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
