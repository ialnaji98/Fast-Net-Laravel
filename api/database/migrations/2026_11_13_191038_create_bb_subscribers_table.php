<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('bb_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('phone', 20)->default('');
            $table->string('address', 120)->default('');
            $table->string('username', 80)->default('');
            $table->string('password', 80)->default('');
            $table->string('package', 60)->default('');
            $table->decimal('price', 8, 2)->default(0);
            $table->string('kind', 20)->default('broadband');
            $table->string('period', 20)->default('month');
            $table->string('start_date', 10)->default('');
            $table->string('expires_on', 10)->default('');
            $table->string('ip_address', 40)->default('');
            $table->string('router_name', 60)->default('');
            $table->string('wifi_ssid', 80)->default('');
            $table->string('wifi_password', 80)->default('');
            $table->string('router_username', 60)->default('');
            $table->string('router_password', 60)->default('');
            $table->string('notes', 500)->default('');
            $table->unsignedBigInteger('network_device_id')->nullable();
            $table->boolean('active')->default(true);
            $table->bigInteger('created_at');
        });
        Schema::create('bb_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained('bb_subscribers')->cascadeOnDelete();
            $table->string('day', 10);
            $table->integer('months')->default(1);
            $table->string('period', 20)->default('month');
            $table->decimal('amount', 8, 2)->default(0);
            $table->string('method', 20)->default('cash');
            $table->string('prev_expires', 10)->default('');
            $table->string('new_expires', 10)->default('');
            $table->string('note', 200)->default('');
            $table->unsignedBigInteger('pay_account_id')->nullable();
            $table->bigInteger('created_at');
            $table->index('day');
        });
    }
    public function down(): void {
        Schema::dropIfExists('bb_payments');
        Schema::dropIfExists('bb_subscribers');
    }
};
