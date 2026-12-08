<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roles = DB::table('roles')->get();

        foreach ($roles as $role) {
            $perms = json_decode($role->permissions ?? '[]', true);
            if (!is_array($perms)) continue;

            $map = [
                'finance.view'   => 'funds.view',
                'finance.add'    => 'funds.add',
                'finance.delete' => 'funds.delete',
            ];

            $added = false;
            foreach ($map as $src => $dst) {
                if (in_array($src, $perms) && !in_array($dst, $perms)) {
                    $perms[] = $dst;
                    $added   = true;
                }
            }

            if ($added) {
                DB::table('roles')->where('id', $role->id)
                    ->update(['permissions' => json_encode(array_values($perms))]);
            }
        }
    }

    public function down(): void
    {
        $roles = DB::table('roles')->get();

        foreach ($roles as $role) {
            $perms = json_decode($role->permissions ?? '[]', true);
            if (!is_array($perms)) continue;

            $remove = ['funds.view', 'funds.add', 'funds.delete'];
            $filtered = array_values(array_diff($perms, $remove));

            if (count($filtered) !== count($perms)) {
                DB::table('roles')->where('id', $role->id)
                    ->update(['permissions' => json_encode($filtered)]);
            }
        }
    }
};
