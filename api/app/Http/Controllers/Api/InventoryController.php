<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends BaseApiController
{
    // GET /api/inventory/items
    public function items()
    {
        $rows = DB::table('inventory_items')
            ->where('active', 1)
            ->where('qty_in_stock', '>', 0)
            ->orderBy('name')
            ->get();
        return response()->json(['rows' => $rows]);
    }

    // POST /api/inventory/withdraw
    public function withdraw(Request $request)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'qty'     => 'required|integer|min:1',
        ]);

        $uid  = $request->user()->id;
        $item = DB::table('inventory_items')->where('id', $request->item_id)->first();
        if (!$item) return response()->json(['error' => 'الصنف غير موجود.'], 404);
        if ($item->qty_in_stock < $request->qty) {
            return response()->json(['error' => 'الكمية غير كافية.'], 422);
        }

        $now = D::now();
        $id  = DB::table('inventory_withdrawals')->insertGetId([
            'item_id'    => $item->id,
            'user_id'    => $uid,
            'qty'        => (int)$request->qty,
            'note'       => $this->str($request->note ?? ''),
            'day'        => $this->str($request->day ?? D::today()),
            'task_id'    => $request->task_id ? (int)$request->task_id : null,
            'created_at' => $now,
        ]);

        DB::table('inventory_items')->where('id', $item->id)->decrement('qty_in_stock', (int)$request->qty);
        return response()->json(['id' => $id]);
    }

    // GET /api/me/withdrawals
    public function myWithdrawals(Request $request)
    {
        $uid  = $request->user()->id;
        $rows = DB::table('inventory_withdrawals as iw')
            ->join('inventory_items as ii', 'ii.id', '=', 'iw.item_id')
            ->where('iw.user_id', $uid)
            ->select('iw.*', 'ii.name as item_name', 'ii.unit')
            ->orderByDesc('iw.created_at')
            ->get();
        return response()->json(['rows' => $rows]);
    }

    // DELETE /api/inventory/withdrawals/:id
    public function cancelWithdrawal(Request $request, int $id)
    {
        $uid = $request->user()->id;
        $row = DB::table('inventory_withdrawals')->where('id', $id)->where('user_id', $uid)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);

        $today = D::today();
        if ($row->day !== $today) return response()->json(['error' => 'يمكنك إلغاء سحوبات اليوم فقط.'], 422);

        DB::table('inventory_items')->where('id', $row->item_id)->increment('qty_in_stock', $row->qty);
        DB::table('inventory_withdrawals')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // GET /api/admin/inventory
    public function index()
    {
        $this->requirePerm('inventory', 'view');
        $rows = DB::table('inventory_items')->orderBy('name')->get();
        return response()->json(['rows' => $rows]);
    }

    // POST /api/admin/inventory
    public function store(Request $request)
    {
        $this->requirePerm('inventory', 'add');
        $request->validate(['name' => 'required|string|max:200']);
        $id = DB::table('inventory_items')->insertGetId([
            'name'         => $this->str($request->name),
            'category'     => $this->str($request->category ?? ''),
            'unit'         => $this->str($request->unit ?? 'قطعة'),
            'qty_in_stock' => $this->num($request->qty_in_stock ?? 0),
            'price'        => $this->num($request->price ?? 0),
            'notes'        => $this->str($request->notes ?? ''),
            'active'       => 1,
            'created_at'   => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    // PUT /api/admin/inventory/:id
    public function update(Request $request, int $id)
    {
        $this->requirePerm('inventory', 'edit');
        $data = [];
        foreach (['name','category','unit','notes'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('price'))  $data['price']  = $this->num($request->price);
        if ($request->has('active')) $data['active'] = $request->active ? 1 : 0;
        DB::table('inventory_items')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/inventory/:id/restock
    public function restock(Request $request, int $id)
    {
        $this->requirePerm('inventory', 'add');
        $request->validate(['qty' => 'required|integer|min:1']);
        DB::table('inventory_items')->where('id', $id)->increment('qty_in_stock', (int)$request->qty);
        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/inventory/:id
    public function destroy(int $id)
    {
        $this->requirePerm('inventory', 'delete');
        $item = DB::table('inventory_items')->where('id', $id)->first();
        if (!$item) return response()->json(['error' => 'غير موجود.'], 404);

        $hasWithdrawals = DB::table('inventory_withdrawals')->where('item_id', $id)->exists();
        if ($hasWithdrawals) {
            DB::table('inventory_items')->where('id', $id)->update(['active' => 0]);
        } else {
            DB::table('inventory_items')->where('id', $id)->delete();
        }
        return response()->json(['ok' => true]);
    }

    // GET /api/admin/inventory/withdrawals
    public function withdrawals()
    {
        $this->requirePerm('inventory', 'view');
        $rows = DB::table('inventory_withdrawals as iw')
            ->join('inventory_items as ii', 'ii.id', '=', 'iw.item_id')
            ->join('users as u', 'u.id', '=', 'iw.user_id')
            ->select('iw.*', 'ii.name as item_name', 'ii.unit', 'u.name as user_name')
            ->orderByDesc('iw.created_at')
            ->get();
        return response()->json(['rows' => $rows]);
    }

    // DELETE /api/admin/inventory/withdrawals/:id
    public function destroyWithdrawal(int $id)
    {
        $this->requirePerm('inventory', 'delete');
        $row = DB::table('inventory_withdrawals')->where('id', $id)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);

        DB::table('inventory_items')->where('id', $row->item_id)->increment('qty_in_stock', $row->qty);
        DB::table('inventory_withdrawals')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
