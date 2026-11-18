<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('phone', 20)->default('');
            $table->string('address', 120)->default('');
            $table->string('speed', 40)->default('');
            $table->string('device_type', 40)->default('');
            $table->string('ip_address', 40)->default('');
            $table->string('username', 80)->default('');
            $table->string('password', 80)->default('');
            $table->decimal('monthly_price', 8, 2)->default(0);
            $table->string('start_date', 10)->default('');
            $table->string('end_date', 10)->default('');
            $table->unsignedBigInteger('network_device_id')->nullable();
            $table->string('router_username', 80)->default('');
            $table->string('router_password', 80)->default('');
            $table->string('wifi_ssid', 100)->default('');
            $table->string('wifi_password', 80)->default('');
            $table->string('notes', 500)->default('');
            $table->boolean('active')->default(true);
            $table->bigInteger('created_at');
        });
        Schema::create('subscriber_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 8, 2);
            $table->string('day', 10);
            $table->string('note', 200)->default('');
            $table->bigInteger('created_at');
        });
    }
    public function down(): void {
        Schema::dropIfExists('subscriber_payments');
        Schema::dropIfExists('subscribers');
    }
};
