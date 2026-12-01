<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('expenses', function (Blueprint $table) {
            $table->unsignedBigInteger('pay_account_id')->nullable()->after('method');
            $table->string('sender_name', 120)->default('')->after('pay_account_id');
            $table->string('reference_no', 80)->default('')->after('sender_name');
            $table->string('receipt_path', 255)->default('')->after('reference_no');
        });
    }
    public function down(): void {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn(['pay_account_id', 'sender_name', 'reference_no', 'receipt_path']);
        });
    }
};
