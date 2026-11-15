<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('overtime', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('day', 10);
            $table->decimal('hours', 6, 2);
            $table->string('note', 300)->default('');
            $table->string('status', 20)->default('pending');
            $table->bigInteger('created_at');
            $table->bigInteger('decided_at')->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('overtime'); }
};
