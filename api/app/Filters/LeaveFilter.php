<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class LeaveFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->query('status')) $query->where('l.status', $request->query('status'));

        return $query;
    }
}
