<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bb_credits', function (Blueprint $table) {
            $table->string('method', 30)->default('cash')->after('note');
            $table->unsignedBigInteger('pay_account_id')->nullable()->after('method');
            $table->string('sender_name', 200)->default('')->after('pay_account_id');
            $table->string('reference_no', 200)->default('')->after('sender_name');
            $table->text('receipt_path')->nullable()->after('reference_no');
        });

        // Backfill from linked bb_payments
        $credits = DB::table('bb_credits')->whereNotNull('bb_payment_id')->get();
        foreach ($credits as $c) {
            $p = DB::table('bb_payments')->where('id', $c->bb_payment_id)->first();
            if (!$p) continue;
            DB::table('bb_credits')->where('id', $c->id)->update([
                'method'         => $p->method        ?? 'cash',
                'pay_account_id' => $p->pay_account_id ?? null,
                'sender_name'    => $p->sender_name    ?? '',
                'reference_no'   => $p->reference_no   ?? '',
                'receipt_path'   => $p->receipt_path   ?? null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('bb_credits', function (Blueprint $table) {
            $table->dropColumn(['method', 'pay_account_id', 'sender_name', 'reference_no', 'receipt_path']);
        });
    }
};
