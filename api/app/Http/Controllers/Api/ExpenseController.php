<?php

namespace App\Http\Controllers\Api;

use App\Filters\ExpenseFilter;
use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseController extends BaseApiController
{
    // GET /api/admin/expenses?from=&to=
    public function index(Request $request, ExpenseFilter $filter)
    {
        $this->requirePerm('expenses', 'view');
        $q = DB::table('expenses');

        $filter->apply($q, $request);

        return response()->json(['rows' => $q->orderByDesc('day')->get()]);
    }

    public function store(Request $request)
    {
        $this->requirePerm('expenses', 'add');
        $request->validate(['amount' => 'required|numeric', 'day' => 'required|string']);
        $id = DB::table('expenses')->insertGetId([
            'note'       => $this->str($request->note ?? $request->title ?? ''),
            'amount'     => $this->num($request->amount),
            'day'        => $this->str($request->day),
            'category'   => $this->str($request->category ?? ''),
            'created_at' => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $this->requirePerm('expenses', 'edit');
        $data = [];
        foreach (['note','day','category'] as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }
        if ($request->has('amount')) $data['amount'] = $this->num($request->amount);
        DB::table('expenses')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroy(int $id)
    {
        $this->requirePerm('expenses', 'delete');
        DB::table('expenses')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
