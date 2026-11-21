<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class DistributorSheetFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->query('from')) $query->where('de.day', '>=', $request->query('from'));
        if ($request->query('to'))   $query->where('de.day', '<=', $request->query('to'));

        return $query;
    }
}
