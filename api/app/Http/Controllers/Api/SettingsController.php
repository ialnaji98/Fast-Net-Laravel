<?php

namespace App\Http\Controllers\Api;

use App\Helpers\SettingsHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends BaseApiController
{
    public function index()
    {
        $this->requireAdmin();
        $all = DB::table('settings')->pluck('value', 'key')->toArray();
        return response()->json($all);
    }

    public function update(Request $request)
    {
        $this->requireAdmin();
        $allowed = [
            'network_name','shift_hours','overtime_rate','jawwal_discount',
            'provider_share_pct',
            'sheet_cards','sheet_card_price','sheet_price',
            'card_qr_prefix','card_per_row',
            'sms_username','sms_password','sms_sender',
        ];

        foreach ($allowed as $key) {
            if ($request->has($key)) {
                SettingsHelper::set($key, (string)$request->$key);
            }
        }

        return response()->json(['ok' => true]);
    }
}
