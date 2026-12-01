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

    // Resize a base64-decoded image to a square data URL (200×200 by default).
    // Falls back to storing the original (capped at 300 KB) when GD/JPEG is unavailable.
    // Returns null on unrecoverable failure.
    protected function resizeToDataUrl(string $b64, int $size = 200): ?string
    {
        $bytes = base64_decode($b64);
        if (!$bytes || strlen($bytes) > 8 * 1024 * 1024) return null;

        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($bytes);
            if ($src) {
                $w = imagesx($src); $h = imagesy($src);
                $min = min($w, $h);
                $sx  = (int)(($w - $min) / 2);
                $sy  = (int)(($h - $min) / 2);
                $thumb = imagecreatetruecolor($size, $size);
                imagecopyresampled($thumb, $src, 0, 0, $sx, $sy, $size, $size, $min, $min);
                imagedestroy($src);
                ob_start();
                if (function_exists('imagejpeg')) {
                    imagejpeg($thumb, null, 85);
                    $out = ob_get_clean(); imagedestroy($thumb);
                    return 'data:image/jpeg;base64,' . base64_encode($out);
                }
                if (function_exists('imagepng')) {
                    imagepng($thumb, null, 6);
                    $out = ob_get_clean(); imagedestroy($thumb);
                    return 'data:image/png;base64,' . base64_encode($out);
                }
                ob_end_clean(); imagedestroy($thumb);
            }
        }

        // GD unavailable — store original, limit to 300 KB raw
        if (strlen($bytes) > 300 * 1024) return null;
        $mime = 'image/jpeg';
        if (str_starts_with($bytes, "\x89PNG"))  $mime = 'image/png';
        elseif (str_starts_with($bytes, 'GIF'))  $mime = 'image/gif';
        elseif (substr($bytes, 8, 4) === 'WEBP') $mime = 'image/webp';
        return "data:{$mime};base64,{$b64}";
    }

    // Resize a base64 image to max width/height preserving aspect ratio.
    protected function resizeImageWide(string $b64, int $maxW = 1200, int $maxH = 1600): ?string
    {
        $bytes = base64_decode($b64);
        if (!$bytes || strlen($bytes) > 10 * 1024 * 1024) return null;

        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($bytes);
            if ($src) {
                $w = imagesx($src); $h = imagesy($src);
                $ratio = min($maxW / $w, $maxH / $h, 1.0);
                $nw = (int)round($w * $ratio);
                $nh = (int)round($h * $ratio);
                $dst = imagecreatetruecolor($nw, $nh);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($src);
                ob_start();
                if (function_exists('imagejpeg')) {
                    imagejpeg($dst, null, 82);
                    $out = ob_get_clean(); imagedestroy($dst);
                    return 'data:image/jpeg;base64,' . base64_encode($out);
                }
                if (function_exists('imagepng')) {
                    imagepng($dst, null, 6);
                    $out = ob_get_clean(); imagedestroy($dst);
                    return 'data:image/png;base64,' . base64_encode($out);
                }
                ob_end_clean(); imagedestroy($dst);
            }
        }

        // GD unavailable — store original, limit to 1 MB
        if (strlen($bytes) > 1024 * 1024) return null;
        $mime = 'image/jpeg';
        if (str_starts_with($bytes, "\x89PNG"))  $mime = 'image/png';
        elseif (str_starts_with($bytes, 'GIF'))  $mime = 'image/gif';
        elseif (substr($bytes, 8, 4) === 'WEBP') $mime = 'image/webp';
        return "data:{$mime};base64,{$b64}";
    }
}
