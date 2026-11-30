<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('sender', 30)->default('');
            $table->string('group_name', 80)->nullable();
            $table->integer('recipients_count')->default(0);
            $table->text('message');
            $table->string('encoding', 10)->default('unicode');
            $table->smallInteger('sms_parts')->default(1);
            $table->string('status', 20)->default('sent'); // sent|failed
            $table->string('api_response', 400)->default('');
            $table->bigInteger('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
