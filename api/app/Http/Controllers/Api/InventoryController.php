<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends BaseApiController
{
    // `attrs` is stored as a JSON object text; expose it to clients as an object.
    private function withAttrs(object $row): object
    {
        $a = $row->attrs ? json_decode($row->attrs, true) : [];
        $row->attrs = is_array($a) ? (object)$a : (object)[];
        return $row;
    }

    // Item details: non-empty string values only, keyed by field name.
    private function cleanAttrs(mixed $in): array
    {
        $out = [];
        foreach ((array)$in as $k => $v) {
            $k = $this->str($k, 40);
            $v = $this->str(is_scalar($v) ? $v : '', 80);
            if ($k !== '' && $v !== '') $out[$k] = $v;
        }
        return $out;
    }

    // Values of a field's list: trimmed, unique, non-empty.
    private function cleanOptions(mixed $in): array
    {
        $out = [];
        foreach ((array)$in as $o) {
            $o = $this->str(is_scalar($o) ? $o : '', 80);
            if ($o !== '' && !in_array($o, $out, true)) $out[] = $o;
        }
        return array_slice($out, 0, 100);
    }

    // Category fields as [{name, options[]}]: unique non-empty names, each with its
    // list of values. Also accepts the older shape (plain field names).
    private function cleanFields(mixed $in): array
    {
        $out  = [];
        $seen = [];
        foreach ((array)$in as $f) {
            $name = is_array($f) ? ($f['name'] ?? '') : $f;
            $name = $this->str(is_scalar($name) ? $name : '', 40);
            if ($name === '' || isset($seen[$name])) continue;
            $seen[$name] = true;
            $out[] = ['name' => $name, 'options' => $this->cleanOptions(is_array($f) ? ($f['options'] ?? []) : [])];
        }
        return array_slice($out, 0, 12);
    }

    private function decodeFields(?string $json): array
    {
        $raw = json_decode($json ?? '[]', true);
        return is_array($raw) ? $this->cleanFields($raw) : [];
    }

    // A value typed for a list field that isn't in its list yet joins the list,
    // so the admin builds the lists just by adding items.
    private function syncOptions(string $category, array $attrs): void
    {
        if ($category === '' || !$attrs) return;
        $cat = DB::table('inventory_categories')->where('name', $category)->first();
        if (!$cat) return;

        $fields  = $this->decodeFields($cat->fields);
        $changed = false;
        foreach ($fields as &$f) {
            $v = $attrs[$f['name']] ?? null;
            if ($v !== null && !in_array($v, $f['options'], true) && count($f['options']) < 100) {
                $f['options'][] = $v;
                $changed = true;
            }
        }
        unset($f);

        if ($changed) {
            DB::table('inventory_categories')->where('id', $cat->id)
                ->update(['fields' => json_encode($fields, JSON_UNESCAPED_UNICODE)]);
        }
    }

    // Item name from its category and detail values, e.g. "راوتر · TP-Link · v2".
    private function buildName(string $category, array $attrs): string
    {
        return $this->str(implode(' · ', array_filter([$category, ...array_values($attrs)])), 200);
    }

    // GET /api/inventory/items
    public function items()
    {
        $rows = DB::table('inventory_items')
            ->where('active', 1)
            ->where('qty_in_stock', '>', 0)
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn($r) => $this->withAttrs($r));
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
        $rows = DB::table('inventory_items')
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn($r) => $this->withAttrs($r));
        $categories = DB::table('inventory_categories')->orderBy('name')->get()
            ->map(function ($c) {
                $c->fields = $this->decodeFields($c->fields);
                return $c;
            });
        return response()->json(['rows' => $rows, 'categories' => $categories]);
    }

    // POST /api/admin/inventory
    public function store(Request $request)
    {
        $this->requirePerm('inventory', 'add');
        $request->validate(['name' => 'nullable|string|max:200']);

        $category = $this->str($request->category ?? '', 60);
        $attrs    = $this->cleanAttrs($request->attrs);
        $name     = $this->str($request->name ?? '', 200) ?: $this->buildName($category, $attrs);
        if ($name === '') return response()->json(['error' => 'الاسم مطلوب.'], 422);

        $id = DB::table('inventory_items')->insertGetId([
            'name'         => $name,
            'category'     => $category,
            'attrs'        => $attrs ? json_encode($attrs, JSON_UNESCAPED_UNICODE) : null,
            'unit'         => $this->str($request->unit ?? 'قطعة') ?: 'قطعة',
            // `qty` is what the admin form sends; `qty_in_stock` kept for API clients.
            'qty_in_stock' => $this->num($request->qty_in_stock ?? $request->qty ?? 0),
            'notes'        => $this->str($request->notes ?? ''),
            'active'       => 1,
            'created_at'   => D::now(),
        ]);
        $this->syncOptions($category, $attrs);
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
        if ($request->has('attrs')) {
            $attrs = $this->cleanAttrs($request->attrs);
            $data['attrs'] = $attrs ? json_encode($attrs, JSON_UNESCAPED_UNICODE) : null;
        }
        if (array_key_exists('name', $data) && $data['name'] === '') {
            return response()->json(['error' => 'الاسم مطلوب.'], 422);
        }
        if ($request->has('active')) $data['active'] = $request->active ? 1 : 0;
        if ($data) DB::table('inventory_items')->where('id', $id)->update($data);

        if (isset($attrs)) {
            $category = $data['category'] ?? DB::table('inventory_items')->where('id', $id)->value('category');
            $this->syncOptions((string)$category, $attrs);
        }
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/inventory-categories
    public function storeCategory(Request $request)
    {
        $this->requirePerm('inventory', 'add');
        $request->validate(['name' => 'required|string|max:60']);
        $name = $this->str($request->name, 60);
        if (DB::table('inventory_categories')->where('name', $name)->exists()) {
            return response()->json(['error' => 'التصنيف موجود.'], 422);
        }
        $id = DB::table('inventory_categories')->insertGetId([
            'name'       => $name,
            'fields'     => json_encode($this->cleanFields($request->fields), JSON_UNESCAPED_UNICODE),
            'created_at' => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    // PUT /api/admin/inventory-categories/:id
    public function updateCategory(Request $request, int $id)
    {
        $this->requirePerm('inventory', 'edit');
        $request->validate(['name' => 'required|string|max:60']);
        $cat = DB::table('inventory_categories')->where('id', $id)->first();
        if (!$cat) return response()->json(['error' => 'غير موجود.'], 404);

        $name = $this->str($request->name, 60);
        if (DB::table('inventory_categories')->where('name', $name)->where('id', '!=', $id)->exists()) {
            return response()->json(['error' => 'التصنيف موجود.'], 422);
        }

        DB::transaction(function () use ($id, $cat, $name, $request) {
            DB::table('inventory_categories')->where('id', $id)->update([
                'name'   => $name,
                'fields' => json_encode($this->cleanFields($request->fields), JSON_UNESCAPED_UNICODE),
            ]);
            // Items reference their category by name: keep them linked on rename.
            if ($cat->name !== $name) {
                DB::table('inventory_items')->where('category', $cat->name)->update(['category' => $name]);
            }
        });
        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/inventory-categories/:id
    // Items keep their category text and details; only the field definition goes.
    public function destroyCategory(int $id)
    {
        $this->requirePerm('inventory', 'delete');
        DB::table('inventory_categories')->where('id', $id)->delete();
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

    // GET /api/tasks/{id}/withdrawals — all withdrawals linked to a task
    public function taskWithdrawals(int $id)
    {
        $rows = DB::table('inventory_withdrawals as iw')
            ->join('inventory_items as ii', 'ii.id', '=', 'iw.item_id')
            ->join('users as u', 'u.id', '=', 'iw.user_id')
            ->where('iw.task_id', $id)
            ->select('iw.*', 'ii.name as item_name', 'ii.unit', 'u.name as user_name')
            ->orderByDesc('iw.created_at')
            ->get();
        return response()->json(['rows' => $rows]);
    }

    // DELETE /api/tasks/{id}/withdrawals/{wid} — employee cancels own task withdrawal
    public function cancelTaskWithdrawal(Request $request, int $id, int $wid)
    {
        $uid = $request->user()->id;
        $row = DB::table('inventory_withdrawals')
            ->where('id', $wid)
            ->where('task_id', $id)
            ->where('user_id', $uid)
            ->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);

        $task = DB::table('tasks')->where('id', $id)->first();
        if ($task && $task->status === 'closed') {
            return response()->json(['error' => 'لا يمكن التعديل على مهمة مغلقة.'], 422);
        }

        DB::table('inventory_items')->where('id', $row->item_id)->increment('qty_in_stock', $row->qty);
        DB::table('inventory_withdrawals')->where('id', $wid)->delete();
        return response()->json(['ok' => true]);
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
