<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class IspCardFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->query('cat'))    $query->where('ic.category_id', (int) $request->query('cat'));
        if ($request->query('batch'))  $query->where('ic.batch_id',    (int) $request->query('batch'));
        if ($request->query('status')) $query->where('ic.status', $request->query('status'));

        if ($request->query('dest')) {
            $dest = $request->query('dest');
            $query->whereIn('ic.batch_id', function ($sub) use ($dest) {
                $sub->select('id')->from('card_batches')->where('destination', $dest);
            });
        }

        if ($request->query('q')) {
            $term = '%' . $request->query('q') . '%';
            $query->where(function ($sq) use ($term) {
                $sq->where('ic.username', 'like', $term)
                   ->orWhere('ic.alias',    'like', $term)
                   ->orWhere('ic.note',     'like', $term);
            });
        }

        return $query;
    }
}
