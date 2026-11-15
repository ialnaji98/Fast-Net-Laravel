<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends BaseApiController
{
    public function index()
    {
        $this->requireAdmin();
        $rows = DB::table('roles')->orderBy('sort_order')->orderBy('name')->get()->map(function ($r) {
            $r->permissions = $r->permissions ? json_decode($r->permissions, true) : [];
            return $r;
        });
        return response()->json(['rows' => $rows]);
    }

    public function store(Request $request)
    {
        $this->requireAdmin();
        $request->validate(['name' => 'required|string|max:200']);
        $id = DB::table('roles')->insertGetId([
            'name'        => $this->str($request->name),
            'color'       => $this->str($request->color ?? '#6366f1', 10),
            'permissions' => json_encode($request->permissions ?? []),
            'is_system'   => 0,
            'sort_order'  => 0,
            'created_at'  => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $this->requireAdmin();
        $data = [];
        if ($request->has('name'))        $data['name']        = $this->str($request->name);
        if ($request->has('color'))       $data['color']       = $this->str($request->color ?? '#6366f1', 10);
        if ($request->has('permissions')) $data['permissions'] = json_encode($request->permissions ?? []);
        if ($data) DB::table('roles')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroy(int $id)
    {
        $this->requireAdmin();
        $role = DB::table('roles')->where('id', $id)->first();
        if ($role && $role->is_system) {
            return response()->json(['error' => 'لا يمكن حذف دور النظام.'], 422);
        }
        if (DB::table('users')->where('role_id', $id)->exists()) {
            return response()->json(['error' => 'الدور مستخدم من موظفين، قم بإعادة تعيينهم أولاً.'], 422);
        }
        DB::table('roles')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
