<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('general_sales', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200)->default('');
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('day', 10);
            $table->string('note', 300)->default('');
            $table->bigInteger('created_at');
            $table->index('day');
        });
        Schema::create('general_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200)->default('');
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('day', 10);
            $table->string('note', 300)->default('');
            $table->bigInteger('created_at');
            $table->index('day');
        });
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('day', 10);
            $table->string('category', 60)->default('أخرى');
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('method', 20)->default('cash');
            $table->string('paid_to', 80)->default('');
            $table->string('note', 300)->default('');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->bigInteger('created_at');
            $table->index('day');
        });
    }
    public function down(): void {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('general_purchases');
        Schema::dropIfExists('general_sales');
    }
};
