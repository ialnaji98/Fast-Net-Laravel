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
        $id = DB::table('network_devices')->insertGetId([
            'name'        => $this->str($request->name),
            'type'        => $this->str($request->type ?? 'ap'),
            'ip'          => $this->str($request->ip ?? ''),
            'mac'         => $this->str($request->mac ?? ''),
            'location'    => $this->str($request->location ?? ''),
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
        foreach (['name','type','ip','mac','location','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('parent_id')) $data['parent_id'] = $request->parent_id ? (int)$request->parent_id : null;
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
