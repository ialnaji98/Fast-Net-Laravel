<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class HotspotController extends BaseApiController
{
    // POST /hotspot/login (public)
    public function login(Request $request)
    {
        $ip  = $request->ip();
        $key = 'hotspot:' . $ip;

        if (RateLimiter::tooManyAttempts($key, 25)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json(['error' => 'محاولات كثيرة، انتظر ' . $seconds . ' ثانية.'], 429);
        }

        RateLimiter::hit($key, 600);

        $alias = trim($request->alias ?? '');
        if (!$alias) {
            return response()->json(['error' => 'الاسم المستعار مطلوب.'], 422);
        }

        $card = DB::table('isp_cards')
            ->whereRaw('LOWER(alias) = ?', [strtolower($alias)])
            ->first();

        if (!$card) {
            return response()->json(['error' => 'الكرت غير موجود.'], 404);
        }

        $pin = trim($request->pin ?? '');
        if ($card->alias_password && $card->alias_password !== $pin) {
            return response()->json(['error' => 'الرقم السري غير صحيح.'], 401);
        }

        if ($card->status === 'inactive') {
            return response()->json(['error' => 'الكرت غير فعال.'], 403);
        }

        if ($card->status === 'active') {
            DB::table('isp_cards')->where('id', $card->id)->update([
                'status'   => 'used',
                'used_at'  => D::now(),
                'used_mac' => $this->str($request->mac ?? ''),
                'used_ip'  => $this->str($request->ip_addr ?? $ip),
            ]);
        }

        $cat = DB::table('card_categories')->where('id', $card->category_id)->first();

        RateLimiter::clear($key);

        return response()->json([
            'ok'       => true,
            'username' => $card->username,
            'password' => $card->password,
            'category' => $cat ? $cat->name : null,
        ]);
    }
}
