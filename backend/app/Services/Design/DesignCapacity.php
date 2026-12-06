<?php

namespace App\Services\Design;

use Carbon\CarbonImmutable;

final class DesignCapacity
{
    public function dayMinutes(CarbonImmutable $day, array $holidays, array $unavailable): int
    {
        $date = $day->toDateString();
        if ($day->isSunday() || in_array($date, $holidays, true) || in_array($date, $unavailable, true)) {
            return 0;
        }

        return $day->isSaturday() ? 300 : 420;
    }

    /** @return array<string, int> */
    public function project(CarbonImmutable $start, callable $capacity, array $booked, int $pendingMinutes, int $minutes): array
    {
        $slots = [];
        for ($offset = 0; $offset < 90; $offset++) {
            $day = $start->addDays($offset);
            $date = $day->toDateString();
            $available = max(0, $capacity($day) - ($booked[$date] ?? 0));
            $ahead = min($available, $pendingMinutes);
            $pendingMinutes -= $ahead;
            $take = min($available - $ahead, $minutes);
            if ($take > 0) {
                $slots[$date] = $take;
                $minutes -= $take;
            }
            if ($minutes === 0) {
                return $slots;
            }
        }

        return [];
    }
}
