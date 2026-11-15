<?php

namespace App\Services;

use App\Helpers\DateHelper as D;
use Illuminate\Support\Facades\DB;

class CardStockService
{
    /** Add qty to a category's stock, creating the row if it doesn't exist. */
    public function addStock(int $catId, int $qty): void
    {
        $exists = DB::table('card_stock')->where('category_id', $catId)->exists();
        if ($exists) {
            DB::table('card_stock')->where('category_id', $catId)->increment('qty', $qty);
        } else {
            DB::table('card_stock')->insert(['category_id' => $catId, 'qty' => $qty]);
        }
    }

    /** Deduct qty from a category's stock. */
    public function deductStock(int $catId, int $qty): void
    {
        DB::table('card_stock')->where('category_id', $catId)->decrement('qty', $qty);
    }

    /** Record a stock movement. */
    public function addMovement(int $catId, string $kind, int $qty, string $refType, ?int $refId, string $note = ''): void
    {
        DB::table('card_stock_movements')->insert([
            'category_id' => $catId,
            'kind'        => $kind,
            'qty'         => $qty,
            'ref_type'    => $refType,
            'ref_id'      => $refId,
            'note'        => $note,
            'created_at'  => D::now(),
        ]);
    }

    /** Reverse a movement and restore stock. */
    public function reverseMovement(object $movement): void
    {
        if ($movement->kind === 'in') {
            $this->deductStock($movement->category_id, $movement->qty);
        } else {
            $this->addStock($movement->category_id, $movement->qty);
        }
        DB::table('card_stock_movements')->where('id', $movement->id)->delete();
    }

    /** Delete all movements tied to a ref and reverse their stock effect. */
    public function reverseByRef(string $refType, int $refId): void
    {
        $movements = DB::table('card_stock_movements')
            ->where('ref_type', $refType)
            ->where('ref_id', $refId)
            ->get();

        foreach ($movements as $m) {
            $this->reverseMovement($m);
        }
    }
}
