<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('bb_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained('bb_subscribers')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('day', 10);
            $table->string('note', 300)->default('');
            $table->bigInteger('created_at');
        });

        Schema::create('bb_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained('bb_subscribers')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('day', 10);
            $table->string('note', 300)->default('');
            $table->bigInteger('created_at');
        });
    }
    public function down(): void {
        Schema::dropIfExists('bb_charges');
        Schema::dropIfExists('bb_credits');
    }
};
