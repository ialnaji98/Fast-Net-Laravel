<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('fund_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id')->nullable(); // null = cash fund
            $table->string('type', 20);                           // deposit | withdrawal
            $table->decimal('amount', 10, 2);
            $table->string('day', 10);
            $table->string('note', 300)->default('');
            $table->unsignedBigInteger('user_id');
            $table->bigInteger('created_at');
            $table->index(['account_id', 'day']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('fund_transactions');
    }
};
