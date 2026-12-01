<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class ExpenseFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($q = $request->query('q')) {
            $like = '%' . $q . '%';
            $query->where(function (Builder $sub) use ($like) {
                $sub->where('e.note', 'like', $like)
                    ->orWhere('e.category', 'like', $like)
                    ->orWhere('e.paid_to', 'like', $like)
                    ->orWhere('e.reference_no', 'like', $like);
            });
        }
        if ($request->query('from')) $query->where('e.day', '>=', $request->query('from'));
        if ($request->query('to'))   $query->where('e.day', '<=', $request->query('to'));

        return $query;
    }
}
