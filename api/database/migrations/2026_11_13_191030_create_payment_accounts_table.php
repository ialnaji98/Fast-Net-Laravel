<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('type', 20)->default('jawwal');
            $table->string('account_number', 40)->default('');
            $table->string('holder_name', 60)->default('');
            $table->string('notes', 300)->default('');
            $table->boolean('active')->default(true);
            $table->bigInteger('created_at');
        });
    }
    public function down(): void { Schema::dropIfExists('payment_accounts'); }
};
