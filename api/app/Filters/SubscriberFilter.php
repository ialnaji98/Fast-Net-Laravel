<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class SubscriberFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->query('status') === 'active')  $query->where('s.active', 1);
        if ($request->query('status') === 'expired') $query->where('s.active', 0);

        if ($request->query('q')) {
            $term = '%' . $request->query('q') . '%';
            $query->where(function ($w) use ($term) {
                $w->where('s.name', 'like', $term)
                  ->orWhere('s.phone', 'like', $term)
                  ->orWhere('s.address', 'like', $term);
            });
        }

        return $query;
    }
}
