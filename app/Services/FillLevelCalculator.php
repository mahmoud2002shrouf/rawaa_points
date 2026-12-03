<?php

declare(strict_types=1);

namespace App\Services;

final class FillLevelCalculator
{
    /**
     * Fill level of a tank measured by a sensor mounted above it, where
     * the tank height is the distance from the sensor down to the bottom.
     */
    public function percentage(?int $distanceMm, ?int $tankHeightMm): ?float
    {
        if ($distanceMm === null || $tankHeightMm === null || $tankHeightMm <= 0) {
            return null;
        }

        $percentage = ($tankHeightMm - $distanceMm) / $tankHeightMm * 100;

        return round(max(0.0, min(100.0, $percentage)), 2);
    }
}
