<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class CardSaleFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->query('from'))        $query->where('cs.day', '>=', $request->query('from'));
        if ($request->query('to'))          $query->where('cs.day', '<=', $request->query('to'));
        if ($request->query('distributor')) $query->where('cs.distributor_id', (int) $request->query('distributor'));

        return $query;
    }
}
