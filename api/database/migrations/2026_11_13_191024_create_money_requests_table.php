<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('money_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->default('advance');
            $table->decimal('amount', 10, 2);
            $table->string('reason', 500)->default('');
            $table->string('status', 20)->default('pending');
            $table->string('admin_note', 300)->default('');
            $table->unsignedBigInteger('salary_id')->nullable();
            $table->tinyInteger('repaid')->default(0);
            $table->bigInteger('repaid_at')->nullable();
            $table->bigInteger('created_at');
            $table->bigInteger('decided_at')->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('money_requests'); }
};
