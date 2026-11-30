<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NetworkDeviceController extends BaseApiController
{
    // GET /api/admin/network-devices?type=
    public function index(Request $request)
    {
        $this->requirePerm('devices', 'view');
        $type = $request->query('type');
        $q    = DB::table('network_devices');
        if ($type && $type !== 'all') $q->where('type', $type);
        return response()->json(['rows' => $q->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $this->requirePerm('devices', 'add');
        $request->validate(['name' => 'required|string|max:200']);
        $type = $this->str($request->type ?? 'router');
        $wifi = $request->wifi_networks ?? [];
        $id = DB::table('network_devices')->insertGetId([
            'name'             => $this->str($request->name),
            'type'             => $type,
            'brand'            => $this->str($request->brand ?? ''),
            'model'            => $this->str($request->model ?? ''),
            'firmware'         => $this->str($request->firmware ?? ''),
            'line'             => $this->str($request->line ?? ''),
            'ip_address'       => $this->str($request->ip_address ?? ''),
            'mac_address'      => $this->str($request->mac_address ?? ''),
            'location'         => $this->str($request->location ?? ''),
            'username'         => $type !== 'switch' ? $this->str($request->username ?? '') : '',
            'password'         => $type !== 'switch' ? $this->str($request->password ?? '') : '',
            'wifi_networks'    => is_array($wifi) && count($wifi) ? json_encode($wifi) : null,
            'parent_device_id' => $request->parent_device_id ? (int)$request->parent_device_id : null,
            'notes'            => $this->str($request->notes ?? ''),
            'created_at'       => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $this->requirePerm('devices', 'edit');
        $data = [];
        foreach (['name','type','brand','model','firmware','line','ip_address','mac_address','location','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('parent_device_id')) {
            $data['parent_device_id'] = $request->parent_device_id ? (int)$request->parent_device_id : null;
        }
        if ($request->has('wifi_networks')) {
            $wifi = $request->wifi_networks ?? [];
            $data['wifi_networks'] = is_array($wifi) && count($wifi) ? json_encode($wifi) : null;
        }

        $type = $data['type'] ?? (DB::table('network_devices')->where('id', $id)->value('type') ?? '');
        if ($type !== 'switch') {
            if ($request->has('username')) $data['username'] = $this->str($request->username ?? '');
            if ($request->has('password')) $data['password'] = $this->str($request->password ?? '');
        } else {
            $data['username'] = '';
            $data['password'] = '';
        }

        DB::table('network_devices')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroy(int $id)
    {
        $this->requirePerm('devices', 'delete');
        DB::table('network_devices')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function storeSubDev(Request $request)
    {
        $this->requirePerm('devices', 'add');
        $request->validate(['subscriber_id' => 'required|integer']);
        $id = DB::table('subscriber_devices')->insertGetId([
            'subscriber_id' => (int)$request->subscriber_id,
            'sub_type'      => $this->str($request->sub_type ?? 'broadband'),
            'name'          => $this->str($request->name ?? ''),
            'ip'            => $this->str($request->ip ?? ''),
            'mac'           => $this->str($request->mac ?? ''),
            'device_type'   => $this->str($request->device_type ?? ''),
            'notes'         => $this->str($request->notes ?? ''),
            'created_at'    => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function updateSubDev(Request $request, int $id)
    {
        $this->requirePerm('devices', 'edit');
        $data = [];
        foreach (['name','ip','mac','device_type','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        DB::table('subscriber_devices')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroySubDev(int $id)
    {
        $this->requirePerm('devices', 'delete');
        DB::table('subscriber_devices')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function topology()
    {
        $this->requirePerm('devices', 'view');
        $devices = DB::table('network_devices')->get();
        return response()->json(['nodes' => $devices]);
    }

    public function ping(Request $request)
    {
        $this->requirePerm('devices', 'view');
        $request->validate(['ip_address' => 'required|ip']);
        $ip = $request->input('ip_address');

        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = 'ping -n 4 -w 2000 ' . escapeshellarg($ip) . ' 2>&1';
        } else {
            $cmd = 'ping -c 4 -W 2 ' . escapeshellarg($ip) . ' 2>&1';
        }

        exec($cmd, $output, $exitCode);

        return response()->json([
            'reachable' => $exitCode === 0,
            'output'    => implode("\n", $output),
        ]);
    }
}
