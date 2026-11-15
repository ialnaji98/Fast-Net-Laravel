<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Each imported Excel file = one batch
        Schema::create('card_batches', function (Blueprint $table) {
            $table->id();
            $table->string('file_name', 200)->default('');
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->unsignedBigInteger('imported_by')->nullable();
            $table->integer('card_count')->default(0);
            $table->decimal('provider_share_pct', 5, 2)->default(0); // snapshot from settings at import time
            $table->string('note', 300)->default('');
            $table->bigInteger('created_at');
        });

        // Template that describes how to abbreviate username/password
        Schema::create('card_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            // username rules
            $table->string('u_prefix', 60)->default('');
            $table->string('u_suffix', 60)->default('');
            $table->unsignedTinyInteger('u_length')->default(0); // 0 = keep full
            $table->string('u_chars', 20)->default('any');       // digits|lower|upper|mixed|any
            // password rules
            $table->string('p_prefix', 60)->default('');
            $table->string('p_suffix', 60)->default('');
            $table->unsignedTinyInteger('p_length')->default(0);
            $table->string('p_chars', 20)->default('any');
            $table->bigInteger('created_at');
        });

        Schema::create('isp_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('batch_id')->nullable()->index();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('username', 100)->unique();
            $table->string('password', 100)->default('');
            $table->string('alias', 200)->nullable();           // abbreviated username
            $table->string('alias_password', 200)->nullable();  // abbreviated password
            $table->string('status', 20)->default('available')->index(); // available|used|blocked
            $table->string('note', 300)->default('');
            $table->bigInteger('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('isp_cards');
        Schema::dropIfExists('card_templates');
        Schema::dropIfExists('card_batches');
    }
};
