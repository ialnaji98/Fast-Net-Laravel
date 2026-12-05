<?php

namespace App\Http\Controllers\Api;

use App\Filters\SubscriberFilter;
use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriberController extends BaseApiController
{
    public function index(Request $request, SubscriberFilter $filter)
    {
        $this->requirePerm('subscribers', 'view');
        $q = DB::table('subscribers as s')
               ->leftJoin('network_devices as nd', 'nd.id', '=', 's.network_device_id')
               ->select('s.*', 'nd.name as device_name');

        $filter->apply($q, $request);

        return response()->json(['rows' => $q->orderBy('s.name')->get()]);
    }

    public function show(int $id)
    {
        $this->requirePerm('subscribers', 'view');
        $sub = DB::table('subscribers as s')
                  ->leftJoin('network_devices as nd', 'nd.id', '=', 's.network_device_id')
                  ->select('s.*', 'nd.name as device_name')
                  ->where('s.id', $id)->first();
        if (!$sub) return response()->json(['error' => 'غير موجود.'], 404);

        $payments = DB::table('subscriber_payments')
            ->where('subscriber_id', $id)
            ->orderByDesc('day')
            ->get();

        $charges = DB::table('subscriber_charges')
            ->where('subscriber_id', $id)
            ->orderByDesc('day')
            ->get();

        $totalIn  = (float) $payments->sum('amount');
        $totalOut = (float) $charges->sum('amount');
        $balance  = (float)($sub->wallet_opening ?? 0) + $totalIn - $totalOut;

        return response()->json([
            'subscriber' => $sub,
            'payments'   => $payments,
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
        $this->requirePerm('subscribers', 'add');
        $request->validate(['name' => 'required|string|max:200']);
        $id = DB::table('subscribers')->insertGetId([
            'name'             => $this->str($request->name),
            'phone'            => $this->str($request->phone ?? ''),
            'address'          => $this->str($request->address ?? ''),
            'device_type'      => $this->str($request->device_type ?? ''),
            'ip_address'       => $this->str($request->ip_address ?? ''),
            'network_device_id'=> $request->network_device_id ? (int)$request->network_device_id : null,
            'router_username'  => $this->str($request->router_username ?? ''),
            'router_password'  => $this->str($request->router_password ?? ''),
            'wifi_ssid'        => $this->str($request->wifi_ssid ?? ''),
            'wifi_password'    => $this->str($request->wifi_password ?? ''),
            'notes'            => $this->str($request->notes ?? ''),
            'wallet_opening'   => $this->num($request->wallet_opening ?? 0),
            'credit_limit'     => max(0, $this->num($request->credit_limit ?? 0)),
            'speed'            => '',
            'username'         => '',
            'password'         => '',
            'monthly_price'    => 0,
            'start_date'       => '',
            'end_date'         => '',
            'active'           => 1,
            'created_at'       => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $this->requirePerm('subscribers', 'edit');
        $data = [];
        foreach (['name','phone','address','device_type','ip_address','router_username','router_password','wifi_ssid','wifi_password','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('network_device_id')) $data['network_device_id'] = $request->network_device_id ? (int)$request->network_device_id : null;
        if ($request->has('active'))         $data['active']         = $request->active ? 1 : 0;
        if ($request->has('wallet_opening')) $data['wallet_opening'] = $this->num($request->wallet_opening);
        if ($request->has('credit_limit'))   $data['credit_limit']   = max(0, $this->num($request->credit_limit));
        DB::table('subscribers')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroy(int $id)
    {
        $this->requirePerm('subscribers', 'delete');
        DB::table('subscriber_charges')->where('subscriber_id', $id)->delete();
        DB::table('subscriber_payments')->where('subscriber_id', $id)->delete();
        DB::table('subscribers')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function storePayment(Request $request, int $id)
    {
        $this->requirePerm('subscribers', 'add');
        $request->validate(['amount' => 'required|numeric|min:0.01']);

        $payAccountId = $this->num($request->input('pay_account_id')) ?: null;
        $method = 'cash';
        if ($payAccountId) {
            $acc    = DB::table('payment_accounts')->where('id', $payAccountId)->value('type');
            $method = $acc ?: 'bank';
        }

        $pid = DB::table('subscriber_payments')->insertGetId([
            'subscriber_id'  => $id,
            'amount'         => $this->num($request->amount),
            'day'            => $this->str($request->day ?? D::today()),
            'note'           => $this->str($request->note ?? ''),
            'method'         => $method,
            'pay_account_id' => $payAccountId,
            'created_at'     => D::now(),
        ]);
        return response()->json(['id' => $pid]);
    }

    public function destroyPayment(int $id)
    {
        $this->requirePerm('subscribers', 'delete');
        DB::table('subscriber_payments')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function storeCharge(Request $request, int $id)
    {
        $this->requirePerm('subscribers', 'add');
        $request->validate(['amount' => 'required|numeric|min:0.01']);
        $cid = DB::table('subscriber_charges')->insertGetId([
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
        $this->requirePerm('subscribers', 'delete');
        DB::table('subscriber_charges')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
