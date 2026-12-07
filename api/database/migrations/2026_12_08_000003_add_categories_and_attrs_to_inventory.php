<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Categories with admin-defined detail fields, e.g. "راوتر" => ["النوع","نوع السوفت"].
        // `fields` is a JSON array of field names. Items reference a category by name.
        if (!Schema::hasTable('inventory_categories')) {
            Schema::create('inventory_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 60)->unique();
                $table->text('fields');
                $table->bigInteger('created_at');
            });
        }

        // Detail values of an item as a JSON object, e.g. {"النوع":"TP-Link","نوع السوفت":"v2"}.
        if (!Schema::hasColumn('inventory_items', 'attrs')) {
            Schema::table('inventory_items', function (Blueprint $table) {
                $table->text('attrs')->nullable();
            });
        }
    }

    public function down(): void {
        if (Schema::hasColumn('inventory_items', 'attrs')) {
            Schema::table('inventory_items', fn(Blueprint $t) => $t->dropColumn('attrs'));
        }
        Schema::dropIfExists('inventory_categories');
    }
};
