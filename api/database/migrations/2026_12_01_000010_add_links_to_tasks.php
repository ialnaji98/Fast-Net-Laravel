<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('bb_sub_id')->nullable()->after('closed_at');
            $table->unsignedBigInteger('device_id')->nullable()->after('bb_sub_id');
        });
    }
    public function down(): void {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['bb_sub_id', 'device_id']);
        });
    }
};
