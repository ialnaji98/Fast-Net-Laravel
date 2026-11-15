<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('annual');
            $table->string('from_day', 10);
            $table->string('to_day', 10);
            $table->integer('days')->default(1);
            $table->string('reason', 300)->default('');
            $table->string('status', 20)->default('pending');
            $table->string('admin_note', 300)->default('');
            $table->boolean('by_admin')->default(false);
            $table->bigInteger('created_at');
            $table->bigInteger('decided_at')->nullable();
            $table->index(['from_day', 'to_day']);
        });
    }
    public function down(): void { Schema::dropIfExists('leaves'); }
};
