<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('distributor_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distributor_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('day', 10);
            $table->string('note', 200)->default('');
            $table->unsignedBigInteger('pay_account_id')->nullable();
            $table->string('ref_number', 60)->default('');
            $table->string('sender_phone', 20)->default('');
            $table->string('sender_name', 60)->default('');
            $table->bigInteger('created_at');
        });
    }
    public function down(): void { Schema::dropIfExists('distributor_payments'); }
};
