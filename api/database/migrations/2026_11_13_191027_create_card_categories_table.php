<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('card_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('price', 8, 2)->default(0);
            $table->decimal('discount', 5, 2)->default(0);
            $table->unsignedSmallInteger('sheet_size')->default(60); // cards per sheet
            $table->boolean('active')->default(true);
            $table->bigInteger('created_at');
        });
    }
    public function down(): void { Schema::dropIfExists('card_categories'); }
};
