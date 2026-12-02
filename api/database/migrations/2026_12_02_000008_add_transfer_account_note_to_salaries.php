<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('salaries', function (Blueprint $table) {
            $table->string('transfer_account', 200)->nullable()->after('transfer_ref');
            $table->string('transfer_note', 500)->nullable()->after('transfer_account');
        });
    }

    public function down(): void
    {
        Schema::table('salaries', function (Blueprint $table) {
            $table->dropColumn(['transfer_account', 'transfer_note']);
        });
    }
};
