<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('bb_subscribers', function (Blueprint $table) {
            $table->string('expires_on', 16)->default('')->change();
        });
        Schema::table('bb_payments', function (Blueprint $table) {
            $table->string('prev_expires', 16)->default('')->change();
            $table->string('new_expires', 16)->default('')->change();
        });
    }
    public function down(): void {
        Schema::table('bb_subscribers', function (Blueprint $table) {
            $table->string('expires_on', 10)->default('')->change();
        });
        Schema::table('bb_payments', function (Blueprint $table) {
            $table->string('prev_expires', 10)->default('')->change();
            $table->string('new_expires', 10)->default('')->change();
        });
    }
};
