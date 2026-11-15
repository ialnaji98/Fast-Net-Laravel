<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('distributor_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distributor_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->integer('sheets')->default(0);
            $table->integer('cards_per_sheet')->default(0);
            $table->decimal('card_price', 8, 2)->default(0);
            $table->decimal('sheet_price', 8, 2)->default(0);
            $table->decimal('amount', 10, 2);
            $table->string('category', 60)->default('');
            $table->string('day', 10);
            $table->string('note', 200)->default('');
            $table->bigInteger('created_at');
        });
    }
    public function down(): void { Schema::dropIfExists('distributor_entries'); }
};
