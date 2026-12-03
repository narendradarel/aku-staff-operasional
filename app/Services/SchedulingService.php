<?php

namespace App\Services;

use Carbon\CarbonImmutable;

// KERANGKA SEMENTARA dari Peran 2.
// Nanti ditimpa dengan versi lengkap oleh Peran 3.
class SchedulingService
{
    public function bounds(string $date, string $startTime, string $endTime): array
    {
        $start = CarbonImmutable::parse("{$date} {$startTime}");
        $end   = CarbonImmutable::parse("{$date} {$endTime}");

        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return [$start, $end];
    }
}