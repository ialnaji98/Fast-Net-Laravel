<?php

namespace App\Services;

use App\Helpers\DateHelper as D;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /** Return the user's currently open shift, or null. */
    public function openShift(int $uid): ?object
    {
        return DB::table('attendance')
            ->where('user_id', $uid)
            ->whereNull('check_out')
            ->orderByDesc('check_in')
            ->first();
    }

    /** Return the user's currently open exit, or null. */
    public function openExit(int $uid): ?object
    {
        return DB::table('exits')
            ->where('user_id', $uid)
            ->whereNull('back_at')
            ->orderByDesc('out_at')
            ->first();
    }

    /**
     * Total personal-exit milliseconds for a set of attendance IDs.
     * Open exits count up to now.
     */
    public function personalOutMs(array $attendanceIds): int
    {
        if (empty($attendanceIds)) return 0;

        $now  = D::now();
        $rows = DB::table('exits')
            ->whereIn('attendance_id', $attendanceIds)
            ->where('kind', 'personal')
            ->get(['out_at', 'back_at']);

        $total = 0;
        foreach ($rows as $r) {
            $total += ($r->back_at ?? $now) - $r->out_at;
        }
        return $total;
    }

    /**
     * Net worked milliseconds for a set of attendance rows,
     * subtracting personal-exit time.
     *
     * @param object[] $rows  attendance rows with id, check_in, check_out
     */
    public function workedMs(array $rows): int
    {
        if (empty($rows)) return 0;

        $now         = D::now();
        $ids         = array_map(fn($r) => $r->id, $rows);
        $personalOut = $this->personalOutMs($ids);

        $worked = 0;
        foreach ($rows as $r) {
            $worked += ($r->check_out ?? $now) - $r->check_in;
        }
        return max(0, $worked - $personalOut);
    }
}
