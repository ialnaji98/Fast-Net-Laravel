<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('network_devices', function (Blueprint $table) {
            $table->string('firmware', 100)->default('');
            $table->text('wifi_networks')->nullable();
        });
    }

    public function down(): void {
        Schema::table('network_devices', function (Blueprint $table) {
            $table->dropColumn(['firmware', 'wifi_networks']);
        });
    }
};
