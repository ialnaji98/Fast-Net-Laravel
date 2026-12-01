<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('bb_subscribers', function (Blueprint $table) {
            $table->decimal('balance', 10, 2)->default(0)->after('price');
        });
    }
    public function down(): void {
        Schema::table('bb_subscribers', function (Blueprint $table) {
            $table->dropColumn('balance');
        });
    }
};
