<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DistanceStatus;
use App\Models\Sensor;
use Carbon\CarbonImmutable;

/**
 * Tells a full tank from a fault when there is no echo: it counts as full only if the
 * sensor's previous uplink, not too long ago, already had the water close to the sensor.
 */
final class BlindZoneResolver
{
    public function resolve(Sensor $sensor, ?DistanceStatus $status, CarbonImmutable $receivedAt): ?DistanceStatus
    {
        if ($status !== DistanceStatus::NoEcho) {
            return $status;
        }

        $since = $receivedAt->subHours(config()->integer('rawaa.online_within_hours'));

        $previous = $sensor->readings()
            ->where('received_at', '<', $receivedAt->format('Y-m-d H:i:s.u'))
            ->where('received_at', '>=', $since->format('Y-m-d H:i:s.u'))
            ->orderByDesc('received_at')
            ->first();

        $waterWasClose = $previous !== null && (
            $previous->distance_status === DistanceStatus::BlindZone
            || ($previous->distance_mm !== null && $previous->distance_mm < config()->integer('rawaa.dds75.near_full_mm'))
        );

        return $waterWasClose ? DistanceStatus::BlindZone : $status;
    }
}
