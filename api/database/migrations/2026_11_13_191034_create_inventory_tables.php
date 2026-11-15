<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('category', 60)->default('');
            $table->string('unit', 20)->default('قطعة');
            $table->decimal('qty_in_stock', 10, 3)->default(0);
            $table->decimal('price', 8, 2)->default(0);
            $table->string('notes', 300)->default('');
            $table->boolean('active')->default(true);
            $table->bigInteger('created_at');
        });
        Schema::create('inventory_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('inventory_items');
            $table->unsignedBigInteger('task_id')->nullable();
            $table->decimal('qty', 10, 3);
            $table->string('note', 300)->default('');
            $table->string('day', 10);
            $table->bigInteger('created_at');
        });
    }
    public function down(): void {
        Schema::dropIfExists('inventory_withdrawals');
        Schema::dropIfExists('inventory_items');
    }
};
