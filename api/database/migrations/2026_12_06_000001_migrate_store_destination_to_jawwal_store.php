<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('card_batches')
            ->where('destination', 'store')
            ->update(['destination' => 'jawwal_store']);
    }

    public function down(): void
    {
        DB::table('card_batches')
            ->where('destination', 'jawwal_store')
            ->update(['destination' => 'store']);
    }
};
