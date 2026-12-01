<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('bb_payments', function (Blueprint $table) {
            $table->string('for_month', 7)->default('')->after('day');
        });
        // Backfill existing payments: use the year-month of the payment day
        DB::table('bb_payments')->where('for_month', '')->update([
            'for_month' => DB::raw("LEFT(day, 7)"),
        ]);
    }
    public function down(): void {
        Schema::table('bb_payments', function (Blueprint $table) {
            $table->dropColumn('for_month');
        });
    }
};
