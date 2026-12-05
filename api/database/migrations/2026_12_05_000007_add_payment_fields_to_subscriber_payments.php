<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('subscriber_payments', function (Blueprint $table) {
            $table->string('method', 30)->default('cash')->after('note');
            $table->unsignedBigInteger('pay_account_id')->nullable()->after('method');
        });
    }

    public function down(): void
    {
        Schema::table('subscriber_payments', function (Blueprint $table) {
            $table->dropColumn(['method', 'pay_account_id']);
        });
    }
};
