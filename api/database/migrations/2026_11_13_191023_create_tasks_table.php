<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('details')->nullable();
            $table->string('due_day', 10)->default('');
            $table->string('priority', 20)->default('normal');
            $table->boolean('extra')->default(false);
            $table->string('status', 20)->default('open');
            $table->string('submit_note', 1000)->default('');
            $table->string('admin_note', 500)->default('');
            $table->bigInteger('created_at');
            $table->bigInteger('submitted_at')->nullable();
            $table->bigInteger('closed_at')->nullable();
        });
    }
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type', 40);
            $table->string('title', 200);
            $table->string('body', 500)->default('');
            $table->unsignedBigInteger('task_id')->nullable();
            $table->bigInteger('read_at')->nullable();
            $table->bigInteger('created_at');
            $table->index('user_id');
        });
    }
    public function down(): void {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('tasks');
    }
};
