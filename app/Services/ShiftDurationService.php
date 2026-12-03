<?php

namespace App\Services;

use App\Models\Shift;
use Carbon\CarbonImmutable;

class ShiftDurationService
{
    public function calculate(Shift $shift): float
    {
        $start = CarbonImmutable::parse(
            '2000-01-01 ' . $shift->start_time
        );

        $end = CarbonImmutable::parse(
            '2000-01-01 ' . $shift->end_time
        );

        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return $start->diffInSeconds($end) / 3600;
    }
}