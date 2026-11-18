<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriberController extends BaseApiController
{
    public function index(Request $request)
    {
        $this->requireAdmin();
        $q = DB::table('subscribers as s')
               ->leftJoin('network_devices as nd', 'nd.id', '=', 's.network_device_id')
               ->select('s.*', 'nd.name as device_name');
        if ($request->query('status') === 'active')  $q->where('s.active', 1);
        if ($request->query('status') === 'expired') $q->where('s.active', 0);
        if ($request->query('q')) {
            $s = '%' . $request->query('q') . '%';
            $q->where(function ($w) use ($s) {
                $w->where('s.name', 'like', $s)->orWhere('s.phone', 'like', $s)->orWhere('s.address', 'like', $s);
            });
        }
        return response()->json(['rows' => $q->orderBy('s.name')->get()]);
    }

    public function show(int $id)
    {
        $this->requireAdmin();
        $sub = DB::table('subscribers as s')
                  ->leftJoin('network_devices as nd', 'nd.id', '=', 's.network_device_id')
                  ->select('s.*', 'nd.name as device_name')
                  ->where('s.id', $id)->first();
        if (!$sub) return response()->json(['error' => 'غير موجود.'], 404);
        $payments = DB::table('subscriber_payments')->where('subscriber_id', $id)->orderByDesc('day')->get();
        return response()->json(['subscriber' => $sub, 'payments' => $payments]);
    }

    public function store(Request $request)
    {
        $this->requireAdmin();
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
        $this->requireAdmin();
        $data = [];
        foreach (['name','phone','address','device_type','ip_address','router_username','router_password','wifi_ssid','wifi_password','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('network_device_id')) $data['network_device_id'] = $request->network_device_id ? (int)$request->network_device_id : null;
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
