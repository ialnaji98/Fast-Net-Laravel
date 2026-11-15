<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use App\Helpers\SettingsHelper;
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
            ->select('cs.*', 'cc.name as category_name', 'cc.price', 'cc.discount');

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
            'qty'         => 'required|integer|min:1',
            'day'         => 'required|string',
        ]);

        $cat = DB::table('card_categories')->where('id', $request->category_id)->first();
        if (!$cat) return response()->json(['error' => 'الفئة غير موجودة.'], 404);

        $qty      = (int) $request->qty;
        $price    = (float) ($cat->price ?? 0);
        $discount = (float) ($cat->discount ?? 0);
        $net      = round($qty * $price * (1 - $discount / 100), 2);

        $id = DB::table('card_sales')->insertGetId([
            'category_id'    => $cat->id,
            'distributor_id' => $request->distributor_id ? (int) $request->distributor_id : null,
            'qty'            => $qty,
            'unit_price'     => $price,
            'discount'       => $discount,
            'net'            => $net,
            'day'            => $this->str($request->day),
            'note'           => $this->str($request->note ?? ''),
            'created_at'     => D::now(),
        ]);

        $this->stock->deductStock($cat->id, $qty);
        $this->stock->addMovement($cat->id, 'out', $qty, 'sale', $id, 'بيع');

        return response()->json(['id' => $id, 'net' => $net]);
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
