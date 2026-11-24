<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('attendance', function (Blueprint $table) {
            $table->string('shift_start', 5)->nullable(); // HH:MM snapshot at check-in time
            $table->string('shift_end',   5)->nullable();
        });
    }

    public function down(): void {
        Schema::table('attendance', function (Blueprint $table) {
            $table->dropColumn(['shift_start', 'shift_end']);
        });
    }
};
