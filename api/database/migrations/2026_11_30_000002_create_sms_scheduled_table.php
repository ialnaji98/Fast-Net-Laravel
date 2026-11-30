<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sms_scheduled', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('type', 20)->default('manual');  // variable|manual|group
            $table->string('sender', 30)->default('');
            $table->text('message');
            $table->longText('payload');                    // JSON: rows/phones/group
            $table->bigInteger('scheduled_at');             // unix timestamp
            $table->string('status', 20)->default('pending'); // pending|sent|failed|cancelled
            $table->text('result')->nullable();
            $table->bigInteger('created_at');
            $table->bigInteger('sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_scheduled');
    }
};
