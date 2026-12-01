<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class TaskFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->query('status')) $query->where('t.status', $request->query('status'));
        if ($request->query('user')) {
            $uid = (int) $request->query('user');
            $query->where(function ($q) use ($uid) {
                $q->where('t.user_id', $uid)
                  ->orWhereExists(function ($sub) use ($uid) {
                      $sub->select(\DB::raw(1))
                          ->from('task_assignments as ta')
                          ->where('ta.user_id', $uid)
                          ->whereColumn('ta.task_id', 't.id');
                  });
            });
        }
        if ($request->query('extra'))  $query->where('t.extra', 1);

        return $query;
    }
}
