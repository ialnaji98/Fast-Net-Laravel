<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SmsController extends BaseApiController
{
    // POST /api/sms/send
    public function send(Request $request)
    {
        $this->requireAdmin();
        $request->validate([
            'group'   => 'required|in:expired,expiring_soon,all',
            'message' => 'required|string|max:500',
        ]);

        $today = date('Y-m-d');
        $q = DB::table('bb_subscribers as s')
            ->whereNotNull('s.phone');

        if ($request->group === 'expired') {
            $q->where('s.expires_on', '<', $today);
        } elseif ($request->group === 'expiring_soon') {
            $q->whereBetween('s.expires_on', [$today, date('Y-m-d', strtotime('+3 days'))]);
        }

        $phones = $q->pluck('phone')->filter()->values();

        // SMS gateway integration goes here
        // For now we return the count without actually sending

        return response()->json(['sent' => $phones->count(), 'phones' => $phones]);
    }
}
