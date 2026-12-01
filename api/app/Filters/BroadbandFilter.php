<?php

namespace App\Filters;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

class BroadbandFilter
{
    public function apply(Builder $query, Request $request): Builder
    {
        if ($request->query('kind')) {
            $query->where('s.kind', $request->query('kind'));
        }

        if ($request->query('q')) {
            $term = '%' . $request->query('q') . '%';
            $query->where(function ($w) use ($term) {
                $w->where('s.name',       'like', $term)
                  ->orWhere('s.phone',      'like', $term)
                  ->orWhere('s.ip_address', 'like', $term)
                  ->orWhere('s.package',    'like', $term);
            });
        }

        if ($request->query('package')) {
            $query->where('s.package', $request->query('package'));
        }

        if ($request->query('device_id')) {
            $query->where('s.network_device_id', (int) $request->query('device_id'));
        }

        if ($request->query('status')) {
            $today = date('Y-m-d');
            $soon  = date('Y-m-d', strtotime('+7 days')) . ' 23:59';
            switch ($request->query('status')) {
                case 'active':
                    $query->where('s.active', 1)->where(function ($w) use ($today) {
                        $w->whereNull('s.expires_on')->orWhere('s.expires_on', '>=', $today);
                    });
                    break;
                case 'inactive':
                    $query->where('s.active', 0);
                    break;
                case 'expired':
                    $query->where('s.active', 1)->where('s.expires_on', '<', $today);
                    break;
                case 'expiring':
                    $query->where('s.active', 1)->whereBetween('s.expires_on', [$today, $soon]);
                    break;
            }
        }

        return $query;
    }
}
