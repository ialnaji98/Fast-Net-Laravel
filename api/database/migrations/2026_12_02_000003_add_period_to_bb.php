<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // period_start: explicit start date for each payment's subscription period
        if (!Schema::hasColumn('bb_payments', 'period_start')) {
            DB::statement("ALTER TABLE bb_payments ADD COLUMN period_start VARCHAR(10) NOT NULL DEFAULT '' AFTER for_month");
            DB::statement("UPDATE bb_payments SET period_start = CONCAT(for_month, '-01') WHERE period_start = '' AND for_month != ''");
        }

        // sub_start: start of subscriber's current active subscription period
        if (!Schema::hasColumn('bb_subscribers', 'sub_start')) {
            DB::statement("ALTER TABLE bb_subscribers ADD COLUMN sub_start VARCHAR(10) NOT NULL DEFAULT '' AFTER start_date");
            DB::statement("UPDATE bb_subscribers SET sub_start = start_date WHERE start_date != '' AND start_date IS NOT NULL");
            DB::statement("UPDATE bb_subscribers SET sub_start = CONCAT(LEFT(expires_on, 7), '-01') WHERE sub_start = '' AND expires_on != ''");
        }
    }

    public function down(): void {
        if (Schema::hasColumn('bb_payments', 'period_start')) {
            DB::statement('ALTER TABLE bb_payments DROP COLUMN period_start');
        }
        if (Schema::hasColumn('bb_subscribers', 'sub_start')) {
            DB::statement('ALTER TABLE bb_subscribers DROP COLUMN sub_start');
        }
    }
};
