<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CardCategoryController extends BaseApiController
{
    public function index()
    {
        $this->requirePerm('cards', 'view');
        return response()->json(['rows' => DB::table('card_categories')->orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $this->requirePerm('cards', 'add');
        $request->validate(['name' => 'required|string|max:200']);
        $id = DB::table('card_categories')->insertGetId([
            'name'       => $this->str($request->name),
            'price'      => $this->num($request->price ?? 0),
            'discount'   => $this->num($request->discount ?? 0),
            'sheet_size' => max(1, (int) ($request->sheet_size ?? 60)),
            'speed'      => $this->str($request->speed ?? '') ?: null,
            'active'     => 1,
            'created_at' => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    public function update(Request $request, int $id)
    {
        $this->requirePerm('cards', 'edit');
        $data = [];
        if ($request->has('name'))          $data['name']          = $this->str($request->name);
        if ($request->has('price'))         $data['price']         = $this->num($request->price);
        if ($request->has('discount'))      $data['discount']      = $this->num($request->discount);
        if ($request->has('sheet_size'))    $data['sheet_size']    = max(1, (int) $request->sheet_size);
        if ($request->has('speed'))         $data['speed']         = $this->str($request->speed ?? '') ?: null;
        if ($request->has('active'))        $data['active']        = $request->active ? 1 : 0;
        if ($request->has('store_enabled'))   $data['store_enabled']   = $request->store_enabled ? 1 : 0;
        if ($request->has('store_price'))    $data['store_price']    = $request->store_price !== null
                                                                         ? $this->num($request->store_price)
                                                                         : null;
        if ($request->has('palpay_enabled')) $data['palpay_enabled'] = $request->palpay_enabled ? 1 : 0;
        DB::table('card_categories')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    public function destroy(int $id)
    {
        $this->requirePerm('cards', 'delete');
        DB::table('card_categories')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
