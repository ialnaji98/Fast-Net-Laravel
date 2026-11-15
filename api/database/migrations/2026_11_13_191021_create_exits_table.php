<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('exits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('attendance')->nullOnDelete();
            $table->string('day', 10);
            $table->string('kind', 20)->default('personal');
            $table->string('reason', 300)->default('');
            $table->integer('expected_min')->default(30);
            $table->bigInteger('out_at');
            $table->bigInteger('back_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('admin_note', 300)->default('');
            $table->bigInteger('created_at');
            $table->bigInteger('decided_at')->nullable();
            $table->index('day');
        });
    }
    public function down(): void { Schema::dropIfExists('exits'); }
};
