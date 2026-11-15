<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use App\Services\CardStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CardSaleController extends BaseApiController
{
    public function __construct(private CardStockService $stock) {}

    // GET /api/admin/cards?from=&to=&distributor=
    public function index(Request $request)
    {
        $this->requireAdmin();

        $q = DB::table('card_sales as cs')
            ->join('card_categories as cc', 'cc.id', '=', 'cs.category_id')
            ->leftJoin('distributors as d', 'd.id', '=', 'cs.distributor_id')
            ->select('cs.*', 'cc.name as category_name', 'cc.price as face_value_cat', 'd.name as distributor_name');

        if ($request->query('from'))        $q->where('cs.day', '>=', $request->query('from'));
        if ($request->query('to'))          $q->where('cs.day', '<=', $request->query('to'));
        if ($request->query('distributor')) $q->where('cs.distributor_id', (int) $request->query('distributor'));

        return response()->json(['rows' => $q->orderByDesc('cs.day')->get()]);
    }

    // POST /api/admin/cards
    public function store(Request $request)
    {
        $this->requireAdmin();
        $request->validate([
            'category_id' => 'required|integer',
            'day'         => 'required|string',
        ]);

        $cat = DB::table('card_categories')->where('id', $request->category_id)->first();
        if (!$cat) return response()->json(['error' => 'الفئة غير موجودة.'], 404);

        $sheetSize  = max(1, (int) ($cat->sheet_size ?? 1));
        $faceValue  = (float) ($cat->price ?? 0);

        // Accept either qty directly or sheets count
        if ($request->filled('sheets') && !$request->filled('qty')) {
            $sheets = (float) $request->sheets;
            $qty    = (int) ceil($sheets * $sheetSize);
        } else {
            $qty    = max(1, (int) $request->qty);
            $sheets = $sheetSize > 0 ? round($qty / $sheetSize, 3) : 0;
        }

        // Sheet price: from request, or distributor default, or settings global
        if ($request->filled('sheet_price')) {
            $sheetPrice = (float) $request->sheet_price;
        } elseif ($request->filled('distributor_id')) {
            $dist       = DB::table('distributors')->where('id', (int) $request->distributor_id)->first();
            $sheetPrice = (float) ($dist->sheet_price ?? 0);
        } else {
            $sheetPrice = (float) (DB::table('settings')->where('key', 'sheet_price')->value('value') ?? 0);
        }

        // Provider share: from settings (live rate for new sales)
        $providerPct  = (float) (DB::table('settings')->where('key', 'provider_share_pct')->value('value') ?? 40);
        $net          = round($sheets * $sheetPrice, 2);
        $providerCost = round($qty * $faceValue * $providerPct / 100, 2);
        $grossProfit  = round($net - $providerCost, 2);

        // Verify stock before committing anything
        $available = $this->stock->getStock($cat->id);
        if ($available < $qty) {
            return response()->json([
                'error'     => "المخزون غير كافٍ. المتاح: {$available} بطاقة، المطلوب: {$qty}.",
                'available' => $available,
            ], 422);
        }

        $id = DB::transaction(function () use ($cat, $qty, $sheets, $sheetPrice, $faceValue, $providerPct, $net, $providerCost, $grossProfit, $request) {
            $id = DB::table('card_sales')->insertGetId([
                'category_id'        => $cat->id,
                'distributor_id'     => $request->distributor_id ? (int) $request->distributor_id : null,
                'qty'                => $qty,
                'sheets'             => $sheets,
                'sheet_price'        => $sheetPrice,
                'face_value'         => $faceValue,
                'provider_share_pct' => $providerPct,
                'net'                => $net,
                'provider_cost'      => $providerCost,
                'gross_profit'       => $grossProfit,
                'day'                => $this->str($request->day),
                'note'               => $this->str($request->note ?? ''),
                'created_at'         => D::now(),
            ]);
            $this->stock->deductStock($cat->id, $qty);
            $this->stock->addMovement($cat->id, 'out', $qty, 'sale', $id, 'بيع');
            return $id;
        });

        return response()->json(['id' => $id, 'net' => $net, 'gross_profit' => $grossProfit]);
    }

    // DELETE /api/admin/cards/:id
    public function destroy(int $id)
    {
        $this->requireAdmin();
        $sale = DB::table('card_sales')->where('id', $id)->first();
        if (!$sale) return response()->json(['error' => 'غير موجود.'], 404);

        $this->stock->reverseByRef('sale', $id);
        DB::table('card_sales')->where('id', $id)->delete();

        return response()->json(['ok' => true]);
    }
}
