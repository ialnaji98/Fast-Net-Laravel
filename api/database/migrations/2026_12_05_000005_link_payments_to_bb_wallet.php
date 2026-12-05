<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bb_credits', function (Blueprint $table) {
            $table->unsignedBigInteger('bb_payment_id')->nullable()->after('id');
        });
        Schema::table('bb_charges', function (Blueprint $table) {
            $table->unsignedBigInteger('bb_payment_id')->nullable()->after('id');
        });

        // Backfill: existing bb_payments → bb_credits + bb_charges
        $payments = DB::table('bb_payments')
            ->join('bb_subscribers', 'bb_subscribers.id', '=', 'bb_payments.subscriber_id')
            ->select(
                'bb_payments.id',
                'bb_payments.subscriber_id',
                'bb_payments.amount',
                'bb_payments.day',
                'bb_payments.note',
                'bb_payments.months',
                'bb_payments.period_start',
                'bb_payments.for_month',
                'bb_payments.created_at',
                'bb_subscribers.price'
            )
            ->get();

        foreach ($payments as $p) {
            $months = max(1, (int) $p->months);
            $price  = (float) $p->price;

            DB::table('bb_credits')->insert([
                'bb_payment_id' => $p->id,
                'subscriber_id' => $p->subscriber_id,
                'amount'        => $p->amount,
                'day'           => $p->day,
                'note'          => $p->note ?: 'دفعة اشتراك',
                'created_at'    => $p->created_at,
            ]);

            if ($price > 0) {
                $chargeAmt = round($months * $price, 2);
                $day       = $p->period_start ?: ($p->for_month ? $p->for_month . '-01' : $p->day);
                $note      = $months > 1 ? "اشتراك {$months} أشهر" : ('اشتراك ' . substr($p->for_month ?: $p->day, 0, 7));
                DB::table('bb_charges')->insert([
                    'bb_payment_id' => $p->id,
                    'subscriber_id' => $p->subscriber_id,
                    'amount'        => $chargeAmt,
                    'day'           => $day,
                    'note'          => $note,
                    'created_at'    => $p->created_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('bb_credits')->whereNotNull('bb_payment_id')->delete();
        DB::table('bb_charges')->whereNotNull('bb_payment_id')->delete();

        Schema::table('bb_credits', function (Blueprint $table) {
            $table->dropColumn('bb_payment_id');
        });
        Schema::table('bb_charges', function (Blueprint $table) {
            $table->dropColumn('bb_payment_id');
        });
    }
};
