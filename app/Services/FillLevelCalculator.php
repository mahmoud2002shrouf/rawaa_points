<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DistanceStatus;

final class FillLevelCalculator
{
    /**
     * Fill level of a tank measured by a sensor mounted above it. The tank height is the distance
     * from the sensor down to the bottom; the offset is the gap from the sensor down to the water
     * when the tank is full, so that a mount raised above the tank can still read 100%.
     */
    public function percentage(?int $distanceMm, ?int $tankHeightMm, int $offsetMm = 0, ?DistanceStatus $status = null): ?float
    {
        if ($tankHeightMm === null || $tankHeightMm <= $offsetMm) {
            return null;
        }

        // Water too close to be measured: there is no distance, but the tank is known to be full.
        if ($status === DistanceStatus::BlindZone) {
            return 100.0;
        }

        if ($distanceMm === null) {
            return null;
        }

        $percentage = ($tankHeightMm - $distanceMm) / ($tankHeightMm - $offsetMm) * 100;

        return round(max(0.0, min(100.0, $percentage)), 2);
    }
}
