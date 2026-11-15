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
            $table->decimal('sheets', 10, 3)->default(0);       // number of sheets sold
            $table->decimal('sheet_price', 10, 2)->default(0);  // price per sheet at sale time
            $table->decimal('face_value', 8, 2)->default(0);    // face value per card at sale time
            $table->decimal('provider_share_pct', 5, 2)->default(0); // snapshot from settings
            $table->decimal('net', 10, 2)->default(0);           // total revenue (sheets × sheet_price)
            $table->decimal('provider_cost', 10, 2)->default(0); // qty × face_value × pct/100
            $table->decimal('gross_profit', 10, 2)->default(0);  // net - provider_cost
            $table->string('note', 200)->default('');
            $table->bigInteger('created_at');
            $table->index('day');
        });
    }
    public function down(): void { Schema::dropIfExists('card_sales'); }
};
