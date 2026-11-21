<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class ExpenseFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->query('from')) $query->where('day', '>=', $request->query('from'));
        if ($request->query('to'))   $query->where('day', '<=', $request->query('to'));

        return $query;
    }
}
