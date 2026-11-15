<?php

namespace App\Helpers;

use Carbon\Carbon;

class DateHelper
{
    const TZ = 'Asia/Gaza';

    public static function dayOf(int $ms = 0): string
    {
        $ms = $ms ?: (int)(microtime(true) * 1000);
        return Carbon::createFromTimestampMs($ms)->setTimezone(self::TZ)->format('Y-m-d');
    }

    public static function today(): string
    {
        return self::dayOf();
    }

    public static function monthOf(int $ms = 0): string
    {
        return substr(self::dayOf($ms), 0, 7);
    }

    public static function weekOf(string $day): string
    {
        $dt = Carbon::parse($day . 'T12:00:00', 'UTC');
        $dayOfWeek = $dt->dayOfWeek;
        $offset = ($dayOfWeek + 1) % 7;
        return $dt->subDays($offset)->format('Y-m-d');
    }

    public static function addDays(string $day, int $n): string
    {
        return Carbon::parse($day . 'T12:00:00', 'UTC')->addDays($n)->format('Y-m-d');
    }

    public static function addMonths(string $day, int $n): string
    {
        return Carbon::parse($day . 'T12:00:00', 'UTC')->addMonths($n)->format('Y-m-d');
    }

    public static function now(): int
    {
        return (int)(microtime(true) * 1000);
    }

    public static function gazaTime(string $day, string $hhmm): int
    {
        return (int) Carbon::createFromFormat('Y-m-d H:i', "$day $hhmm", self::TZ)->getPreciseTimestamp(3);
    }

    public static function normPhone(string $p): string
    {
        $p = preg_replace('/[^\d+]/', '', $p);
        $p = preg_replace('/^\+?970/', '0', $p);
        $p = preg_replace('/^\+?972/', '0', $p);
        return $p;
    }

    public static function isDay(string $d): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
    }

    public static function isMonth(string $m): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}$/', $m);
    }
}
