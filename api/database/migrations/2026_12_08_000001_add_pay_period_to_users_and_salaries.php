<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // How each employee is paid: 'weekly' (default) or 'monthly'.
        if (!Schema::hasColumn('users', 'pay_period')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('pay_period', 10)->default('weekly');
            });
        }

        // Period of each salary record. For 'monthly' rows salaries.month is YYYY-MM;
        // for 'weekly' rows it holds the week's start date (YYYY-MM-DD, Saturday).
        // Rows that existed before this column are keyed by month, hence the default.
        if (!Schema::hasColumn('salaries', 'period')) {
            Schema::table('salaries', function (Blueprint $table) {
                $table->string('period', 10)->default('monthly');
            });
        }
    }

    public function down(): void {
        if (Schema::hasColumn('users', 'pay_period')) {
            Schema::table('users', fn(Blueprint $t) => $t->dropColumn('pay_period'));
        }
        if (Schema::hasColumn('salaries', 'period')) {
            Schema::table('salaries', fn(Blueprint $t) => $t->dropColumn('period'));
        }
    }
};
