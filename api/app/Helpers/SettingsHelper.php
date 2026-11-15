<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;

class SettingsHelper
{
    public static function get(): array
    {
        $s = DB::table('settings')->pluck('value', 'key')->toArray();
        return [
            'network_name'    => $s['network_name']    ?? 'فاست نت',
            'shift_hours'     => (int)($s['shift_hours']     ?? 8),
            'overtime_rate'   => (float)($s['overtime_rate']   ?? 0),
            'jawwal_discount' => isset($s['jawwal_discount']) ? (float)$s['jawwal_discount'] : 6,
            'sheet_cards'     => (int)($s['sheet_cards']     ?? 60),
            'sheet_card_price'=> (float)($s['sheet_card_price'] ?? 2),
            'sheet_price'     => (float)($s['sheet_price']     ?? 110),
            'card_categories' => DB::table('card_categories')->where('active', 1)->orderBy('id')->get(['id','name','price'])->toArray(),
        ];
    }

    public static function set(string $key, string $value): void
    {
        DB::table('settings')->upsert(['key' => $key, 'value' => $value], ['key'], ['value']);
    }
}
