<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('money_requests', function (Blueprint $table) {
            $table->string('day', 10)->default('')->after('reason');
            $table->string('category', 100)->default('أخرى')->after('day');
            $table->string('paid_to', 200)->default('')->after('category');
            $table->unsignedBigInteger('pay_account_id')->nullable()->after('paid_to');
        });
    }
    public function down(): void {
        Schema::table('money_requests', function (Blueprint $table) {
            $table->dropColumn(['day', 'category', 'paid_to', 'pay_account_id']);
        });
    }
};
