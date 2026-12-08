<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $roles = DB::table('roles')->get(['id', 'permissions']);

        foreach ($roles as $role) {
            $perms   = json_decode($role->permissions ?? '[]', true) ?: [];
            $updated = false;

            // salaries.add → salaries.pay
            if (in_array('salaries.add', $perms)) {
                $perms   = array_values(array_filter($perms, fn($p) => $p !== 'salaries.add'));
                $perms[] = 'salaries.pay';
                $updated = true;
            }

            // leaves.edit → leaves.approve
            if (in_array('leaves.edit', $perms)) {
                $perms   = array_values(array_filter($perms, fn($p) => $p !== 'leaves.edit'));
                $perms[] = 'leaves.approve';
                $updated = true;
            }

            // cards.add was used for both buying stock AND selling — keep cards.add (buying) and add cards.sell
            if (in_array('cards.add', $perms) && !in_array('cards.sell', $perms)) {
                $perms[] = 'cards.sell';
                $updated = true;
            }

            // distributors.add was used for both creating/entries AND payments — keep it and add distributors.pay
            if (in_array('distributors.add', $perms) && !in_array('distributors.pay', $perms)) {
                $perms[] = 'distributors.pay';
                $updated = true;
            }

            if ($updated) {
                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode(array_values($perms)),
                ]);
            }
        }
    }

    public function down(): void
    {
        $roles = DB::table('roles')->get(['id', 'permissions']);

        foreach ($roles as $role) {
            $perms   = json_decode($role->permissions ?? '[]', true) ?: [];
            $updated = false;

            if (in_array('salaries.pay', $perms)) {
                $perms   = array_values(array_filter($perms, fn($p) => $p !== 'salaries.pay'));
                $perms[] = 'salaries.add';
                $updated = true;
            }

            if (in_array('leaves.approve', $perms)) {
                $perms   = array_values(array_filter($perms, fn($p) => $p !== 'leaves.approve'));
                $perms[] = 'leaves.edit';
                $updated = true;
            }

            if (in_array('cards.sell', $perms)) {
                $perms   = array_values(array_filter($perms, fn($p) => $p !== 'cards.sell'));
                $updated = true;
            }

            if (in_array('distributors.pay', $perms)) {
                $perms   = array_values(array_filter($perms, fn($p) => $p !== 'distributors.pay'));
                $updated = true;
            }

            if ($updated) {
                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode(array_values($perms)),
                ]);
            }
        }
    }
};
