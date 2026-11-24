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
        $perms = $user->permissions ?? [];
        return in_array("$module.$action", $perms) || in_array("$module.*", $perms);
    }

    protected function requirePerm(string $module, string $action): void
    {
        if (!$this->hasPerm($module, $action)) {
            abort(response()->json(['error' => 'ما عندك صلاحية.'], 403));
        }
    }

    // Resize a base64-decoded image to a square JPEG data URL (200×200 by default).
    // Returns null on failure or if the raw bytes exceed 8 MB.
    protected function resizeToDataUrl(string $b64, int $size = 200): ?string
    {
        $bytes = base64_decode($b64);
        if (!$bytes || strlen($bytes) > 8 * 1024 * 1024) return null;

        $src = @imagecreatefromstring($bytes);
        if (!$src) return null;

        $w = imagesx($src); $h = imagesy($src);
        $min = min($w, $h);
        $sx  = (int)(($w - $min) / 2);
        $sy  = (int)(($h - $min) / 2);

        $thumb = imagecreatetruecolor($size, $size);
        imagecopyresampled($thumb, $src, 0, 0, $sx, $sy, $size, $size, $min, $min);
        imagedestroy($src);

        ob_start();
        imagejpeg($thumb, null, 85);
        $out = ob_get_clean();
        imagedestroy($thumb);

        return 'data:image/jpeg;base64,' . base64_encode($out);
    }
}
