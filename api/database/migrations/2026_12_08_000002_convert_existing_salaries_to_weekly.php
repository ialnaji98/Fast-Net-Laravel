<?php

use App\Helpers\DateHelper as D;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Salaries paid before pay cycles existed are keyed by month (YYYY-MM) but were
// paid on a weekly basis. Re-key them as weekly records of the week (Saturday
// start, Asia/Gaza) in which they were paid.
return new class extends Migration {
    public function up(): void {
        DB::table('salaries')
            ->where('period', 'monthly')
            ->whereRaw('LENGTH(month) = 7')
            ->orderBy('id')
            ->get(['id', 'paid_at'])
            ->each(function ($row) {
                DB::table('salaries')->where('id', $row->id)->update([
                    'period' => 'weekly',
                    'month'  => D::weekOf(D::dayOf((int) $row->paid_at)),
                ]);
            });
    }

    public function down(): void {
        DB::table('salaries')
            ->where('period', 'weekly')
            ->orderBy('id')
            ->get(['id', 'paid_at'])
            ->each(function ($row) {
                DB::table('salaries')->where('id', $row->id)->update([
                    'period' => 'monthly',
                    'month'  => D::monthOf((int) $row->paid_at),
                ]);
            });
    }
};
