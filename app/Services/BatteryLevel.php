<?php

declare(strict_types=1);

namespace App\Services;

use LogicException;

final class BatteryLevel
{
    /**
     * Charge left as a percentage, spread evenly between the empty and full voltages. An estimate:
     * the lithium cell's voltage stays nearly flat for most of its life and then drops quickly.
     */
    public function percentage(float|string|null $volts): ?int
    {
        if ($volts === null) {
            return null;
        }

        $empty = config()->float('rawaa.battery.empty_volts');
        $full = config()->float('rawaa.battery.full_volts');

        if ($full <= $empty) {
            throw new LogicException('RAWAA_BATTERY_FULL_VOLTS must be above RAWAA_BATTERY_EMPTY_VOLTS.');
        }

        return (int) round(max(0.0, min(1.0, ((float) $volts - $empty) / ($full - $empty))) * 100);
    }
}
