<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'network_name'    => 'فاست نت',
            'shift_hours'     => '8',
            'overtime_rate'   => '10',
            'jawwal_discount'    => '6',
            'provider_share_pct' => '40',
            'sheet_cards'        => '60',
            'sheet_card_price'   => '2',
            'sheet_price'        => '110',
            'mt_host'         => '',
            'mt_port'         => '8728',
            'mt_user'         => 'admin',
            'mt_pass'         => '',
            'mt_enabled'      => '0',
            'card_template'   => '',
            'card_qr_prefix'  => '',
            'card_per_row'    => '2',
        ];
        foreach ($defaults as $key => $value) {
            DB::table('settings')->insertOrIgnore(['key' => $key, 'value' => $value]);
        }

        $t = (int)(microtime(true) * 1000);
        $cats = [
            ['name' => 'كرت ساعتين', 'price' => 2,  'discount' => 0, 'sheet_size' => 60, 'active' => 1, 'created_at' => $t],
            ['name' => 'كرت يوم',    'price' => 5,  'discount' => 0, 'sheet_size' => 30, 'active' => 1, 'created_at' => $t],
            ['name' => 'كرت أسبوع', 'price' => 25,  'discount' => 0, 'sheet_size' => 10, 'active' => 1, 'created_at' => $t],
            ['name' => 'كرت شهر',   'price' => 80,  'discount' => 0, 'sheet_size' => 5,  'active' => 1, 'created_at' => $t],
        ];
        foreach ($cats as $cat) {
            DB::table('card_categories')->insertOrIgnore($cat);
        }

        DB::table('card_templates')->insertOrIgnore([
            'name'       => 'افتراضي',
            'u_prefix'   => '',
            'u_suffix'   => '',
            'u_length'   => 0,
            'u_chars'    => 'any',
            'p_prefix'   => '',
            'p_suffix'   => '',
            'p_length'   => 0,
            'p_chars'    => 'any',
            'created_at' => $t,
        ]);
    }
}
