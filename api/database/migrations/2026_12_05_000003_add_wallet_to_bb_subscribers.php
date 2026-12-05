<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('bb_subscribers', function (Blueprint $table) {
            $table->decimal('wallet_opening', 10, 2)->default(0)->after('balance');
            $table->decimal('credit_limit',   10, 2)->default(0)->after('wallet_opening');
        });
    }
    public function down(): void {
        Schema::table('bb_subscribers', function (Blueprint $table) {
            $table->dropColumn(['wallet_opening', 'credit_limit']);
        });
    }
};
