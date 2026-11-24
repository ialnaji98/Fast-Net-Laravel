<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('employee_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('day'); // 0=Sun … 6=Sat
            $table->string('start_time', 5); // HH:MM
            $table->string('end_time',   5); // HH:MM
            $table->unique(['user_id', 'day']);
        });
    }

    public function down(): void { Schema::dropIfExists('employee_shifts'); }
};
