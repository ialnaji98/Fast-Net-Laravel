<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('card_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('card_categories')->cascadeOnDelete();
            $table->unsignedBigInteger('distributor_id')->nullable();
            $table->string('day', 10);
            $table->integer('qty')->default(1);
            $table->decimal('unit_price', 8, 2)->default(0);
            $table->decimal('discount', 5, 2)->default(0);
            $table->decimal('net', 10, 2)->default(0);
            $table->string('note', 200)->default('');
            $table->bigInteger('created_at');
            $table->index('day');
        });
    }
    public function down(): void { Schema::dropIfExists('card_sales'); }
};
