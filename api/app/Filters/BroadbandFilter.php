<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class BroadbandFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->query('kind')) $query->where('s.kind', $request->query('kind'));

        if ($request->query('q')) {
            $term = '%' . $request->query('q') . '%';
            $query->where(function ($w) use ($term) {
                $w->where('s.name',       'like', $term)
                  ->orWhere('s.phone',      'like', $term)
                  ->orWhere('s.ip_address', 'like', $term);
            });
        }

        return $query;
    }
}
