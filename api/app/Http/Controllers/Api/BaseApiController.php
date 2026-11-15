<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BaseApiController extends Controller
{
    protected function str(mixed $v, int $max = 300): string
    {
        return mb_substr(trim((string)($v ?? '')), 0, $max);
    }

    protected function num(mixed $v, float $d = 0): float
    {
        $x = floatval($v);
        return is_finite($x) ? $x : $d;
    }

    protected function ok(): array
    {
        return ['ok' => true];
    }

    protected function isAdmin(): bool
    {
        $user = auth()->user();
        return $user && $user->role === 'admin';
    }

    protected function requireAdmin()
    {
        if (!$this->isAdmin()) {
            abort(response()->json(['error' => 'ما عندك صلاحية.'], 403));
        }
    }

    protected function hasPerm(string $module, string $action): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        if ($user->role === 'admin') return true;
        $perms = $user->_permissions;
        return in_array("$module.$action", $perms) || in_array("$module.*", $perms);
    }

    protected function requirePerm(string $module, string $action): void
    {
        if (!$this->hasPerm($module, $action)) {
            abort(response()->json(['error' => 'ما عندك صلاحية.'], 403));
        }
    }
}
