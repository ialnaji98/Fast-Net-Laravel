<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SetupController extends BaseApiController
{
    public function store(Request $request)
    {
        if (DB::table('users')->where('role', 'admin')->exists()) {
            return response()->json(['error' => 'النظام مُعدّ مسبقاً.'], 403);
        }

        $request->validate([
            'name'     => 'required|string|max:200',
            'phone'    => 'required|string|max:30',
            'password' => 'required|string|min:6',
        ]);

        if ($request->network_name) {
            DB::table('settings')->upsert(
                ['key' => 'network_name', 'value' => $this->str($request->network_name, 100)],
                ['key'], ['value']
            );
        }

        $user = User::create([
            'name'      => $this->str($request->name),
            'phone'     => D::normPhone($request->phone),
            'password'  => Hash::make($request->password),
            'role'      => 'admin',
            'job_title' => 'المدير',
            'active'    => true,
        ]);

        $token = $user->createToken('spa')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $user->toPublicArray(),
        ]);
    }
}
