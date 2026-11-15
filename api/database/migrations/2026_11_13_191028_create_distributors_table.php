<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('distributors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('phone', 20)->default('');
            $table->string('notes', 500)->default('');
            $table->decimal('opening_balance', 10, 2)->default(0);
            $table->decimal('sheet_price', 10, 2)->default(0); // default sheet price for this distributor
            $table->boolean('active')->default(true);
            $table->bigInteger('created_at');
        });
    }
    public function down(): void { Schema::dropIfExists('distributors'); }
};
