<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('money_requests', function (Blueprint $table) {
            $table->string('type', 20)->default('expense')->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('money_requests', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
