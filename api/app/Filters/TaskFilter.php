<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class TaskFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->query('status')) $query->where('t.status', $request->query('status'));
        if ($request->query('user'))   $query->where('t.user_id', (int) $request->query('user'));
        if ($request->query('extra'))  $query->where('t.extra', 1);

        return $query;
    }
}
