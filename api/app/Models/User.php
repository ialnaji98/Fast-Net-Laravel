<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role',
        'job_title', 'avatar', 'active', 'role_id',
        'id_number', 'address', 'payout_type', 'bank_name',
        'bank_account', 'bank_iban', 'wallet_number',
        'base_salary', 'pay_period', 'start_date', 'notes',
        'department_id', 'manager_id', 'perm_dist',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    public function getPermissionsAttribute(): array
    {
        if ($this->role === 'admin') return [];
        if (!$this->role_id) return [];
        $role = DB::table('roles')->where('id', $this->role_id)->first();
        return $role ? json_decode($role->permissions ?? '[]', true) : [];
    }

    public function toPublicArray(): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'phone'       => $this->phone,
            'email'       => $this->email ?? null,
            'job_title'   => $this->job_title ?? '',
            'avatar'      => $this->avatar ?? null,
            'role'        => $this->role,
            'active'      => (bool)($this->active ?? true),
            'perm_dist'   => $this->perm_dist ?? null,
            'permissions'  => $this->permissions,
        ];
    }
}
