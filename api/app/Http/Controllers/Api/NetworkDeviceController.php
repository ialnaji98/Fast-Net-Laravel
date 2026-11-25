<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NetworkDeviceController extends BaseApiController
{
    // GET /api/admin/network-devices?tab=
    public function index(Request $request)
    {
        $this->requireAdmin();
        $tab = $request->query('tab');
        $q   = DB::table('network_devices');
        if ($tab && $tab !== 'all') $q->where('type', $tab);
        return response()->json(['rows' => $q->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $this->requireAdmin();
        $request->validate(['name' => 'required|string|max:200']);
        $type = $this->str($request->type ?? 'router');
        $id = DB::table('network_devices')->insertGetId([
            'name'        => $this->str($request->name),
            'type'        => $type,
            'line'        => $this->str($request->line ?? ''),
            'ip'          => $this->str($request->ip ?? ''),
            'mac'         => $this->str($request->mac ?? ''),
            'location'    => $this->str($request->location ?? ''),
            'username'    => $type !== 'switch' ? $this->str($request->username ?? '') : '',
            'password'    => $type !== 'switch' ? $this->str($request->password ?? '') : '',
            'parent_id'   => $request->parent_id ? (int)$request->parent_id : null,
            'notes'       => $this->str($request->notes ?? ''),
            'created_at'  => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $this->requireAdmin();
        $data = [];
        foreach (['name','type','line','ip','mac','location','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('parent_id')) $data['parent_id'] = $request->parent_id ? (int)$request->parent_id : null;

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
        $this->requireAdmin();
        DB::table('network_devices')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function storeSubDev(Request $request)
    {
        $this->requireAdmin();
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
        $this->requireAdmin();
        $data = [];
        foreach (['name','ip','mac','device_type','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        DB::table('subscriber_devices')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroySubDev(int $id)
    {
        $this->requireAdmin();
        DB::table('subscriber_devices')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function topology()
    {
        $this->requireAdmin();
        $devices = DB::table('network_devices')->get();
        return response()->json(['nodes' => $devices]);
    }
}
