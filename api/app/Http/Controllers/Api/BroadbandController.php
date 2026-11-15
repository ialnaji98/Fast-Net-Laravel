<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BroadbandController extends BaseApiController
{
    // GET /api/admin/broadband?kind=
    public function index(Request $request)
    {
        $this->requireAdmin();
        $q = DB::table('bb_subscribers');
        if ($request->query('kind')) $q->where('kind', $request->query('kind'));
        return response()->json(['rows' => $q->orderBy('name')->get()]);
    }

    public function show(int $id)
    {
        $this->requireAdmin();
        $sub = DB::table('bb_subscribers')->where('id', $id)->first();
        if (!$sub) return response()->json(['error' => 'غير موجود.'], 404);
        $payments = DB::table('bb_payments')->where('subscriber_id', $id)->orderByDesc('day')->get();
        return response()->json(['subscriber' => $sub, 'payments' => $payments]);
    }

    public function store(Request $request)
    {
        $this->requireAdmin();
        $request->validate(['name' => 'required|string|max:200']);
        $now = D::now();
        $id  = DB::table('bb_subscribers')->insertGetId([
            'name'          => $this->str($request->name),
            'phone'         => $this->str($request->phone ?? ''),
            'username'      => $this->str($request->username ?? ''),
            'password'      => $this->str($request->password ?? ''),
            'package'       => $this->str($request->package ?? ''),
            'price'         => $this->num($request->price ?? 0),
            'kind'          => $this->str($request->kind ?? 'broadband'),
            'ip_address'    => $this->str($request->ip_address ?? ''),
            'mac_address'   => $this->str($request->mac_address ?? ''),
            'active'        => 1,
            'expires_on'    => $request->expires_on ? $this->str($request->expires_on) : null,
            'notes'         => $this->str($request->notes ?? ''),
            'created_at'    => $now,
        ]);
        return response()->json(['id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $this->requireAdmin();
        $data = [];
        foreach (['name','phone','username','password','package','kind','ip_address','mac_address','notes','expires_on'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('price'))  $data['price']  = $this->num($request->price);
        if ($request->has('active')) $data['active'] = $request->active ? 1 : 0;
        DB::table('bb_subscribers')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroy(int $id)
    {
        $this->requireAdmin();
        DB::table('bb_payments')->where('subscriber_id', $id)->delete();
        DB::table('bb_subscribers')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function storePayment(Request $request, int $id)
    {
        $this->requireAdmin();
        $request->validate(['amount' => 'required|numeric|min:0.01']);
        $sub = DB::table('bb_subscribers')->where('id', $id)->first();
        if (!$sub) return response()->json(['error' => 'غير موجود.'], 404);

        $months = (int)($request->months ?? 1);
        $nowDay = D::today();
        $curExp = $sub->expires_on && $sub->expires_on >= $nowDay ? $sub->expires_on : $nowDay;
        $newExp = D::addMonths($curExp, $months);

        $pid = DB::table('bb_payments')->insertGetId([
            'subscriber_id' => $id,
            'amount'        => $this->num($request->amount),
            'method'        => $this->str($request->method ?? 'cash'),
            'months'        => $months,
            'from_day'      => $curExp,
            'to_day'        => $newExp,
            'day'           => $this->str($request->day ?? $nowDay),
            'note'          => $this->str($request->note ?? ''),
            'created_at'    => D::now(),
        ]);

        DB::table('bb_subscribers')->where('id', $id)->update(['expires_on' => $newExp]);
        return response()->json(['id' => $pid, 'expires_on' => $newExp]);
    }

    public function destroyPayment(int $id)
    {
        $this->requireAdmin();
        $p = DB::table('bb_payments')->where('id', $id)->first();
        if (!$p) return response()->json(['error' => 'غير موجود.'], 404);

        // Revert expiry: subtract months
        $sub = DB::table('bb_subscribers')->where('id', $p->subscriber_id)->first();
        if ($sub && $sub->expires_on === $p->to_day) {
            DB::table('bb_subscribers')->where('id', $p->subscriber_id)->update(['expires_on' => $p->from_day]);
        }

        DB::table('bb_payments')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // Router credentials
    public function credentials()
    {
        $this->requireAdmin();
        return response()->json(['rows' => DB::table('router_credentials')->orderBy('name')->get()]);
    }

    public function storeCredential(Request $request)
    {
        $this->requireAdmin();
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
        $this->requireAdmin();
        $data = [];
        foreach (['name','ip','username','password','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        DB::table('router_credentials')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroyCredential(int $id)
    {
        $this->requireAdmin();
        DB::table('router_credentials')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
