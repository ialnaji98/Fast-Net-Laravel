<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use App\Services\CardStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CardStockController extends BaseApiController
{
    public function __construct(private CardStockService $stock) {}

    // GET /api/admin/card-stock
    public function index()
    {
        $this->requirePerm('cards', 'view');

        $stocks = DB::table('card_stock as cs')
            ->join('card_categories as cc', 'cc.id', '=', 'cs.category_id')
            ->select('cs.*', 'cc.name as category_name', 'cc.price', 'cc.discount')
            ->get();

        $movements = DB::table('card_stock_movements as m')
            ->leftJoin('card_categories as cc', 'cc.id', '=', 'm.category_id')
            ->select('m.*', 'cc.name as category_name')
            ->orderByDesc('m.created_at')
            ->limit(100)
            ->get();

        return response()->json(['stock' => $stocks, 'movements' => $movements]);
    }

    // GET /api/admin/card-stock/available  — {category_id: qty, ...}
    public function available()
    {
        $this->requirePerm('cards', 'view');
        $rows = DB::table('card_stock')->get(['category_id', 'qty']);
        $map  = [];
        foreach ($rows as $r) {
            $map[$r->category_id] = (int) $r->qty;
        }
        return response()->json($map);
    }

    // POST /api/admin/card-stock/restock
    public function restock(Request $request)
    {
        $this->requirePerm('cards', 'add');
        $request->validate([
            'category_id' => 'required|integer',
            'qty'         => 'required|integer|min:1',
        ]);

        $catId = (int) $request->category_id;
        $qty   = (int) $request->qty;
        $note  = $this->str($request->note ?? 'إضافة يدوية');

        $this->stock->addStock($catId, $qty);
        $this->stock->addMovement($catId, 'in', $qty, 'manual', null, $note);

        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/card-stock/movements/:id
    public function destroyMovement(int $id)
    {
        $this->requirePerm('cards', 'delete');
        $movement = DB::table('card_stock_movements')->where('id', $id)->first();
        if (!$movement) return response()->json(['error' => 'غير موجود.'], 404);

        $this->stock->reverseMovement($movement);
        return response()->json(['ok' => true]);
    }

    // GET /api/admin/card-purchases
    public function purchases()
    {
        $this->requirePerm('cards', 'view');
        $rows = DB::table('card_purchases as cp')
            ->leftJoin('card_categories as cc', 'cc.id', '=', 'cp.category_id')
            ->select('cp.*', 'cc.name as category_name')
            ->orderByDesc('cp.day')
            ->get();
        return response()->json(['rows' => $rows]);
    }

    // POST /api/admin/card-purchases
    public function storePurchase(Request $request)
    {
        $this->requirePerm('cards', 'add');
        $request->validate([
            'category_id' => 'required|integer',
            'qty'         => 'required|integer|min:1',
        ]);

        $catId = (int) $request->category_id;
        $qty   = (int) $request->qty;

        $id = DB::table('card_purchases')->insertGetId([
            'category_id' => $catId,
            'qty'         => $qty,
            'unit_price'  => $this->num($request->unit_price ?? 0),
            'total'       => $this->num($request->total ?? ($qty * $this->num($request->unit_price ?? 0))),
            'supplier'    => $this->str($request->supplier ?? ''),
            'day'         => $this->str($request->day ?? D::today()),
            'note'        => $this->str($request->note ?? ''),
            'created_at'  => D::now(),
        ]);

        $this->stock->addStock($catId, $qty);
        $this->stock->addMovement($catId, 'in', $qty, 'purchase', $id, 'شراء كروت');

        return response()->json(['id' => $id]);
    }

    // DELETE /api/admin/card-purchases/:id
    public function destroyPurchase(int $id)
    {
        $this->requirePerm('cards', 'delete');
        $purchase = DB::table('card_purchases')->where('id', $id)->first();
        if (!$purchase) return response()->json(['error' => 'غير موجود.'], 404);

        $this->stock->reverseByRef('purchase', $id);
        DB::table('card_purchases')->where('id', $id)->delete();

        return response()->json(['ok' => true]);
    }
}
