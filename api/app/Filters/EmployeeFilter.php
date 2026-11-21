<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class EmployeeFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($q = $request->query('q')) {
            $like = '%' . $q . '%';
            $query->where(function (Builder $sub) use ($like) {
                $sub->where('u.name', 'like', $like)
                    ->orWhere('u.phone', 'like', $like)
                    ->orWhere('u.job_title', 'like', $like);
            });
        }

        if ($request->query('role_id'))
            $query->where('u.role_id', (int) $request->query('role_id'));

        if ($request->query('dept_id'))
            $query->where('u.department_id', (int) $request->query('dept_id'));

        if ($request->query('active') !== null && $request->query('active') !== '')
            $query->where('u.active', (int) $request->query('active'));

        return $query;
    }
}
