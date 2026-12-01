<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('bb_payments', function (Blueprint $table) {
            $table->string('receipt_path', 255)->nullable()->after('reference_no');
        });
    }
    public function down(): void {
        Schema::table('bb_payments', function (Blueprint $table) {
            $table->dropColumn('receipt_path');
        });
    }
};
