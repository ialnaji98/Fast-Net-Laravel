<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('day', 10);
            $table->bigInteger('check_in');
            $table->bigInteger('check_out')->nullable();
            $table->string('note', 300)->default('');
            $table->boolean('edited')->default(false);
            $table->index('day');
        });
    }
    public function down(): void { Schema::dropIfExists('attendance'); }
};
