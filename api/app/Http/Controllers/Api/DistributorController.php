<?php

namespace App\Http\Controllers\Api;

use App\Filters\DistributorSheetFilter;
use App\Helpers\DateHelper as D;
use App\Helpers\SettingsHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DistributorController extends BaseApiController
{
    private function calcTotals(int $distId): array
    {
        $entries = DB::table('distributor_entries')->where('distributor_id', $distId)->get();
        $dist    = DB::table('distributors')->where('id', $distId)->first();

        $sheets  = $entries->where('kind', 'sheet')->sum('total');
        $debt    = $entries->where('kind', 'debt')->sum('total');
        $credit  = $entries->where('kind', 'credit')->sum('total');
        $owed    = round(($dist->opening_balance ?? 0) + $sheets + $debt - $credit, 2);
        $paid    = round(DB::table('distributor_payments')->where('distributor_id', $distId)->sum('amount'), 2);
        return [
            'owed'      => $owed,
            'paid'      => $paid,
            'remaining' => round($owed - $paid, 2),
        ];
    }

    // GET /api/admin/distributors
    public function index()
    {
        $this->requirePerm('distributors', 'view');
        $distributors = DB::table('distributors')->orderBy('name')->get();
        return response()->json([
            'rows' => $distributors->map(function ($d) {
                return array_merge((array)$d, $this->calcTotals($d->id));
            }),
        ]);
    }

    // GET /api/admin/distributors/:id
    public function show(int $id)
    {
        $this->requirePerm('distributors', 'view');
        $dist = DB::table('distributors')->where('id', $id)->first();
        if (!$dist) return response()->json(['error' => 'غير موجود.'], 404);

        $entries  = DB::table('distributor_entries as de')
            ->where('de.distributor_id', $id)
            ->orderByDesc('de.day')
            ->get();
        $payments = DB::table('distributor_payments')
            ->where('distributor_id', $id)
            ->orderByDesc('day')
            ->get();

        return response()->json([
            'distributor' => array_merge((array)$dist, $this->calcTotals($id)),
            'entries'     => $entries,
            'payments'    => $payments,
        ]);
    }

    // POST /api/admin/distributors
    public function store(Request $request)
    {
        $this->requirePerm('distributors', 'add');
        $request->validate(['name' => 'required|string|max:200']);
        $id = DB::table('distributors')->insertGetId([
            'name'            => $this->str($request->name),
            'phone'           => $this->str($request->phone ?? ''),
            'opening_balance' => $this->num($request->opening_balance ?? 0),
            'sheet_price'     => $this->num($request->sheet_price ?? 0),
            'notes'           => $this->str($request->notes ?? ''),
            'created_at'      => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    // PUT /api/admin/distributors/:id
    public function update(Request $request, int $id)
    {
        $this->requirePerm('distributors', 'edit');
        $data = [];
        foreach (['name','phone','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('opening_balance')) $data['opening_balance'] = $this->num($request->opening_balance);
        if ($request->has('sheet_price'))     $data['sheet_price']     = $this->num($request->sheet_price ?? 0);
        DB::table('distributors')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/distributors/:id/entries
    public function storeEntry(Request $request, int $id)
    {
        $this->requirePerm('distributors', 'add');
        $request->validate(['kind' => 'required|in:sheet,debt,credit']);
        $cfg = SettingsHelper::get();
        $now = D::now();

        $kind    = $request->kind;
        $sheets  = 0;
        $cardQty = 0;
        $total   = 0;

        if ($kind === 'sheet') {
            $sheets     = (int)($request->sheets ?? 0);
            $cardsPerSh = $cfg['sheet_cards'];
            $cardQty    = $sheets * $cardsPerSh;
            $total      = round($sheets * $cfg['sheet_price'], 2);

            // Update card stock per category if provided
            if ($request->category_id) {
                $catId = (int)$request->category_id;
                DB::table('card_stock')->where('category_id', $catId)->increment('qty', $cardQty);
                DB::table('card_stock_movements')->insert([
                    'category_id' => $catId,
                    'kind'        => 'in',
                    'qty'         => $cardQty,
                    'ref_type'    => 'dist_entry',
                    'ref_id'      => 0,
                    'note'        => "استلام من موزع",
                    'created_at'  => $now,
                ]);
            }
        } else {
            $total = $this->num($request->amount ?? 0);
        }

        $entryId = DB::table('distributor_entries')->insertGetId([
            'distributor_id' => $id,
            'kind'           => $kind,
            'sheets'         => $sheets,
            'card_qty'       => $cardQty,
            'total'          => $total,
            'day'            => $this->str($request->day ?? D::today()),
            'note'           => $this->str($request->note ?? ''),
            'category_id'    => $request->category_id ? (int)$request->category_id : null,
            'created_at'     => $now,
        ]);

        // Update card_stock_movements ref_id
        if ($kind === 'sheet' && $request->category_id) {
            DB::table('card_stock_movements')
                ->where('ref_type', 'dist_entry')
                ->where('ref_id', 0)
                ->where('created_at', $now)
                ->update(['ref_id' => $entryId]);
        }

        return response()->json(['id' => $entryId]);
    }

    // DELETE /api/admin/distributor-entries/:id
    public function destroyEntry(int $id)
    {
        $this->requirePerm('distributors', 'delete');
        $entry = DB::table('distributor_entries')->where('id', $id)->first();
        if (!$entry) return response()->json(['error' => 'غير موجود.'], 404);

        if ($entry->kind === 'sheet' && $entry->category_id && $entry->card_qty > 0) {
            DB::table('card_stock')->where('category_id', $entry->category_id)->decrement('qty', $entry->card_qty);
            DB::table('card_stock_movements')->where('ref_type', 'dist_entry')->where('ref_id', $id)->delete();
        }

        DB::table('distributor_entries')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/distributors/:id/payments
    public function storePayment(Request $request, int $id)
    {
        $this->requirePerm('distributors', 'add');
        $request->validate(['amount' => 'required|numeric|min:0.01']);
        $pid = DB::table('distributor_payments')->insertGetId([
            'distributor_id' => $id,
            'amount'         => $this->num($request->amount),
            'method'         => $this->str($request->method ?? 'cash'),
            'day'            => $this->str($request->day ?? D::today()),
            'note'           => $this->str($request->note ?? ''),
            'created_at'     => D::now(),
        ]);
        return response()->json(['id' => $pid]);
    }

    // PUT /api/admin/distributor-payments/:id
    public function updatePayment(Request $request, int $id)
    {
        $this->requirePerm('distributors', 'edit');
        $data = [];
        if ($request->has('amount')) $data['amount'] = $this->num($request->amount);
        if ($request->has('method')) $data['method'] = $this->str($request->method);
        if ($request->has('day'))    $data['day']    = $this->str($request->day);
        if ($request->has('note'))   $data['note']   = $this->str($request->note ?? '');
        DB::table('distributor_payments')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/distributor-payments/:id
    public function destroyPayment(int $id)
    {
        $this->requirePerm('distributors', 'delete');
        DB::table('distributor_payments')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // GET /api/admin/sheets?from=&to=
    public function sheets(Request $request, DistributorSheetFilter $filter)
    {
        $this->requirePerm('distributors', 'view');
        $cfg = SettingsHelper::get();

        $q = DB::table('distributor_entries as de')
            ->join('distributors as d', 'd.id', '=', 'de.distributor_id')
            ->where('de.kind', 'sheet')
            ->select('de.*', 'd.name as distributor_name');

        $filter->apply($q, $request);

        return response()->json(['rows' => $q->orderByDesc('de.day')->get(), 'cfg' => $cfg]);
    }
}
