<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('network_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->default('');
            $table->string('type', 40)->default('router');
            $table->string('brand', 60)->default('');
            $table->string('model', 60)->default('');
            $table->string('serial_number', 60)->default('');
            $table->string('ip_address', 40)->default('');
            $table->string('mac_address', 20)->default('');
            $table->string('location', 120)->default('');
            $table->string('status', 20)->default('active');
            $table->string('purchase_date', 10)->default('');
            $table->string('warranty_until', 10)->default('');
            $table->string('notes', 500)->default('');
            $table->unsignedBigInteger('parent_device_id')->nullable();
            $table->bigInteger('created_at');
        });
        Schema::create('subscriber_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subscriber_id')->nullable();
            $table->string('device_type', 40)->default('broadband');
            $table->string('name', 80)->default('');
            $table->string('brand', 60)->default('');
            $table->string('model', 60)->default('');
            $table->string('serial_number', 60)->default('');
            $table->string('mac_address', 20)->default('');
            $table->string('ip_address', 40)->default('');
            $table->string('status', 20)->default('deployed');
            $table->string('assigned_date', 10)->default('');
            $table->string('returned_date', 10)->default('');
            $table->string('notes', 500)->default('');
            $table->unsignedBigInteger('parent_device_id')->nullable();
            $table->bigInteger('created_at');
        });
    }
    public function down(): void {
        Schema::dropIfExists('subscriber_devices');
        Schema::dropIfExists('network_devices');
    }
};
