<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('card_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('card_categories')->cascadeOnDelete();
            $table->integer('qty')->default(0);
            $table->unique('category_id');
        });
        Schema::create('card_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('card_categories')->cascadeOnDelete();
            $table->string('kind', 20)->default('in');
            $table->integer('qty');
            $table->string('ref_type', 30)->default('manual');
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('note', 200)->default('');
            $table->bigInteger('created_at');
            $table->index('category_id');
        });
    }
    public function down(): void {
        Schema::dropIfExists('card_stock_movements');
        Schema::dropIfExists('card_stock');
    }
};
