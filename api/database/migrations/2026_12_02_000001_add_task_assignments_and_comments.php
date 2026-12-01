<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // 1. Many-to-many assignments (one task → many employees)
        if (!Schema::hasTable('task_assignments')) {
            Schema::create('task_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('task_id');
                $table->unsignedBigInteger('user_id');
                $table->bigInteger('created_at');
                $table->unique(['task_id', 'user_id']);
                $table->index('task_id');
            });
            // Migrate existing tasks into assignments table (only once, when table is new)
            DB::statement('INSERT INTO task_assignments (task_id, user_id, created_at)
                           SELECT id, user_id, created_at FROM tasks WHERE user_id IS NOT NULL');
        }

        // 2. Comments/replies on tasks
        if (!Schema::hasTable('task_comments')) {
            Schema::create('task_comments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('task_id');
                $table->unsignedBigInteger('user_id');
                $table->text('body');
                $table->bigInteger('created_at');
                $table->index('task_id');
            });
        }

        // 4. Make user_id nullable (drop FK if exists, then modify)
        $hasFk = collect(DB::select("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks'
            AND CONSTRAINT_TYPE = 'FOREIGN KEY' AND CONSTRAINT_NAME = 'tasks_user_id_foreign'"))->isNotEmpty();
        if ($hasFk) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
        }
        DB::statement('ALTER TABLE tasks MODIFY user_id BIGINT UNSIGNED NULL');
    }

    public function down(): void {
        Schema::dropIfExists('task_comments');
        Schema::dropIfExists('task_assignments');
    }
};
