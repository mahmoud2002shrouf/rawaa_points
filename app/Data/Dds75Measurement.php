<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\DistanceStatus;

/**
 * One DDS75 measurement. A null field means the sensor reported nothing usable for it.
 */
final readonly class Dds75Measurement
{
    public function __construct(
        public ?float $batteryV,
        public ?int $distanceMm,
        public ?float $temperatureC,
        public ?DistanceStatus $distanceStatus = null,
    ) {}
}
