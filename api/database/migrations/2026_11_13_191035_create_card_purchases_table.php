<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('card_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('card_categories')->cascadeOnDelete();
            $table->string('day', 10);
            $table->integer('qty');
            $table->decimal('unit_price', 8, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->string('supplier', 80)->default('');
            $table->string('note', 300)->default('');
            $table->bigInteger('created_at');
            $table->index('day');
        });
    }
    public function down(): void { Schema::dropIfExists('card_purchases'); }
};
