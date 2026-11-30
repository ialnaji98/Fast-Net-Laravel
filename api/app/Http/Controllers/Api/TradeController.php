<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TradeController extends BaseApiController
{
    // GET /api/admin/trade-report?m=YYYY-MM
    public function index(Request $request)
    {
        $this->requirePerm('trade', 'view');
        $m = $request->query('m', D::monthOf());

        $sales     = DB::table('general_sales')->where('day', 'like', "$m%")->orderByDesc('day')->get();
        $purchases = DB::table('general_purchases')->where('day', 'like', "$m%")->orderByDesc('day')->get();

        $totalSales     = $sales->sum('amount');
        $totalPurchases = $purchases->sum('amount');

        return response()->json([
            'sales'          => $sales,
            'purchases'      => $purchases,
            'total_sales'    => $totalSales,
            'total_purchases'=> $totalPurchases,
            'profit'         => round($totalSales - $totalPurchases, 2),
            'month'          => $m,
        ]);
    }

    public function storeSale(Request $request)
    {
        $this->requirePerm('trade', 'add');
        $request->validate(['amount' => 'required|numeric', 'day' => 'required|string']);
        $id = DB::table('general_sales')->insertGetId([
            'title'      => $this->str($request->title ?? ''),
            'amount'     => $this->num($request->amount),
            'day'        => $this->str($request->day),
            'note'       => $this->str($request->note ?? ''),
            'created_at' => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function updateSale(Request $request, int $id)
    {
        $this->requirePerm('trade', 'edit');
        $data = [];
        if ($request->has('title'))  $data['title']  = $this->str($request->title ?? '');
        if ($request->has('amount')) $data['amount'] = $this->num($request->amount);
        if ($request->has('day'))    $data['day']    = $this->str($request->day);
        if ($request->has('note'))   $data['note']   = $this->str($request->note ?? '');
        DB::table('general_sales')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroySale(int $id)
    {
        $this->requirePerm('trade', 'delete');
        DB::table('general_sales')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function storePurchase(Request $request)
    {
        $this->requirePerm('trade', 'add');
        $request->validate(['amount' => 'required|numeric', 'day' => 'required|string']);
        $id = DB::table('general_purchases')->insertGetId([
            'title'      => $this->str($request->title ?? ''),
            'amount'     => $this->num($request->amount),
            'day'        => $this->str($request->day),
            'note'       => $this->str($request->note ?? ''),
            'created_at' => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function updatePurchase(Request $request, int $id)
    {
        $this->requirePerm('trade', 'edit');
        $data = [];
        if ($request->has('title'))  $data['title']  = $this->str($request->title ?? '');
        if ($request->has('amount')) $data['amount'] = $this->num($request->amount);
        if ($request->has('day'))    $data['day']    = $this->str($request->day);
        if ($request->has('note'))   $data['note']   = $this->str($request->note ?? '');
        DB::table('general_purchases')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroyPurchase(int $id)
    {
        $this->requirePerm('trade', 'delete');
        DB::table('general_purchases')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
