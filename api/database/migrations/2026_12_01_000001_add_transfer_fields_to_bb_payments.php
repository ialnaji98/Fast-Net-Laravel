<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('bb_payments', function (Blueprint $table) {
            $table->string('sender_name', 120)->default('')->after('pay_account_id');
            $table->string('reference_no', 80)->default('')->after('sender_name');
        });
    }
    public function down(): void {
        Schema::table('bb_payments', function (Blueprint $table) {
            $table->dropColumn(['sender_name', 'reference_no']);
        });
    }
};
