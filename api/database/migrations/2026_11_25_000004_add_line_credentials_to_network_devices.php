<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('network_devices', function (Blueprint $table) {
            $table->string('line', 20)->default('');
            $table->string('username', 100)->default('');
            $table->string('password', 100)->default('');
        });
    }

    public function down(): void {
        Schema::table('network_devices', function (Blueprint $table) {
            $table->dropColumn(['line', 'username', 'password']);
        });
    }
};
