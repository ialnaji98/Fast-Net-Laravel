<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('details')->nullable();
            $table->string('due_day', 10)->default('');
            $table->string('priority', 20)->default('normal');
            $table->boolean('extra')->default(false);
            $table->string('status', 20)->default('open');
            $table->string('submit_note', 1000)->default('');
            $table->string('admin_note', 500)->default('');
            $table->bigInteger('created_at');
            $table->bigInteger('submitted_at')->nullable();
            $table->bigInteger('closed_at')->nullable();
        });
    }
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type', 40);
            $table->string('title', 200);
            $table->string('body', 500)->default('');
            $table->unsignedBigInteger('task_id')->nullable();
            $table->bigInteger('read_at')->nullable();
            $table->bigInteger('created_at');
            $table->index('user_id');
        });

        Schema::create('store_orders', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->string('mobile', 20);
            $table->string('otp', 64)->nullable();
            $table->bigInteger('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->string('status', 20)->default('pending_otp'); // pending_otp|completed|failed|expired
            $table->decimal('total', 10, 2)->default(0);
            $table->bigInteger('created_at');
            $table->bigInteger('completed_at')->nullable();
            $table->index('token');
        });

        Schema::create('store_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->index();
            $table->unsignedBigInteger('card_cat_id')->nullable();
            $table->string('cat_name', 100)->default('');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 8, 2)->default(0);
        });

        Schema::create('store_order_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->index();
            $table->unsignedBigInteger('card_id')->nullable();
            $table->string('cat_name', 100)->default('');
            $table->string('username', 100)->default('');
            $table->string('password', 100)->default('');
        });
    }
    public function down(): void {
        Schema::dropIfExists('store_order_cards');
        Schema::dropIfExists('store_order_items');
        Schema::dropIfExists('store_orders');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('tasks');
    }
};
