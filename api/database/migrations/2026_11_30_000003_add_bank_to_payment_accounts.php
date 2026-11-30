<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payment_accounts', function (Blueprint $table) {
            $table->string('bank', 80)->default('')->after('holder_name');
            $table->string('account_type', 20)->default('')->after('bank');
        });
    }

    public function down(): void
    {
        Schema::table('payment_accounts', function (Blueprint $table) {
            $table->dropColumn(['bank', 'account_type']);
        });
    }
};
