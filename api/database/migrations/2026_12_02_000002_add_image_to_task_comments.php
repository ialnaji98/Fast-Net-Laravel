<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('task_comments', 'image')) {
            \DB::statement('ALTER TABLE task_comments ADD COLUMN image MEDIUMTEXT NULL AFTER body');
        }
    }

    public function down(): void {
        if (Schema::hasColumn('task_comments', 'image')) {
            Schema::table('task_comments', function ($table) {
                $table->dropColumn('image');
            });
        }
    }
};
