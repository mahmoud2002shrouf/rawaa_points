<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\Dds75Measurement;
use App\Enums\DistanceStatus;
use App\Exceptions\UndecodableUplink;

/**
 * Reads Dragino DDS75-LB/LB2 uplinks, from TTN's decoded_payload and/or the raw frame.
 *
 * Frame on fPort 2 (8 bytes, big-endian): battery mV (2), distance mm (2),
 * interrupt flag (1), DS18B20 temperature (2, signed), ultrasonic sensor flag (1).
 */
final class Dds75Decoder
{
    private const MEASUREMENT_PORT = 2;

    private const FRAME_LENGTH = 8;

    private const NO_TEMPERATURE_PROBE = 0x0CCC;

    private const KNOWN_KEYS = ['Bat', 'BatV', 'Distance', 'distance_mm', 'TempC_DS18B20'];

    /**
     * Returns null for uplinks that carry no measurement, such as device status on fPort 5.
     *
     * @param  array<array-key, mixed>|null  $decodedPayload
     *
     * @throws UndecodableUplink
     */
    public function decode(?int $fPort, ?string $frmPayload, ?array $decodedPayload): ?Dds75Measurement
    {
        if ($fPort !== null && $fPort !== self::MEASUREMENT_PORT) {
            return null;
        }

        $decodedPayload ??= [];
        $hasDecodedValues = array_intersect(self::KNOWN_KEYS, array_keys($decodedPayload)) !== [];
        $bytes = $this->bytes($frmPayload);

        if ($bytes === null && ! $hasDecodedValues) {
            throw new UndecodableUplink(sprintf(
                'No usable decoded_payload, and frm_payload is not a base64 frame of %d bytes.',
                self::FRAME_LENGTH,
            ));
        }

        $battery = $bytes === null ? null : ((($bytes[0] << 8) | $bytes[1]) & 0x3FFF) / 1000;
        $distance = $bytes === null ? null : ($bytes[2] << 8) | $bytes[3];
        $sensorFlag = $bytes[7] ?? null;

        // TTN's formatter wins for battery and distance when it supplies them.
        $battery = $this->number($decodedPayload, 'BatV', 'Bat') ?? $battery;
        $distance = $this->number($decodedPayload, 'distance_mm', 'Distance') ?? $distance;
        $sensorFlag = $this->number($decodedPayload, 'Sensor_flag') ?? $sensorFlag;

        // The raw frame wins for temperature: formatters disagree on its scale, and some
        // turn the "no probe" marker into a believable number.
        $temperature = $bytes === null
            ? $this->number($decodedPayload, 'TempC_DS18B20')
            : $this->temperature(($bytes[5] << 8) | $bytes[6]);

        $status = $this->distanceStatus($distance, $sensorFlag);

        return new Dds75Measurement(
            batteryV: $this->validBattery($battery),
            distanceMm: $status === DistanceStatus::Valid ? (int) round((float) $distance) : null,
            temperatureC: $this->validTemperature($temperature),
            distanceStatus: $status,
        );
    }

    /**
     * @return list<int>|null
     */
    private function bytes(?string $frmPayload): ?array
    {
        $binary = base64_decode($frmPayload ?? '', true);

        if ($binary === false || strlen($binary) !== self::FRAME_LENGTH) {
            return null;
        }

        return array_map(ord(...), str_split($binary));
    }

    /**
     * @param  array<array-key, mixed>  $payload
     */
    private function number(array $payload, string ...$keys): ?float
    {
        foreach ($keys as $key) {
            if (isset($payload[$key]) && is_numeric($payload[$key])) {
                return (float) $payload[$key];
            }
        }

        return null;
    }

    private function temperature(int $raw): ?float
    {
        if ($raw === self::NO_TEMPERATURE_PROBE) {
            return null;
        }

        $signed = $raw >= 0x8000 ? $raw - 0x10000 : $raw;

        return $signed / config()->integer('rawaa.dds75.temperature_divisor');
    }

    private function validBattery(?float $volts): ?float
    {
        return $volts !== null && $volts > 0 && $volts < 10 ? round($volts, 2) : null;
    }

    /**
     * Judged from this uplink alone. A zero is ambiguous (Dragino documents it as "nothing detected",
     * and water inside the blind zone can cause it too), so it is reported as no echo here.
     */
    private function distanceStatus(int|float|null $millimetres, int|float|null $sensorFlag): ?DistanceStatus
    {
        return match (true) {
            $sensorFlag !== null && (int) $sensorFlag === 0 => DistanceStatus::SensorMissing,
            $millimetres === null => null,
            $millimetres <= 0 => DistanceStatus::NoEcho,
            $millimetres < config()->integer('rawaa.dds75.min_distance_mm') => DistanceStatus::BlindZone,
            $millimetres > config()->integer('rawaa.dds75.max_distance_mm') => DistanceStatus::OutOfRange,
            default => DistanceStatus::Valid,
        };
    }

    /** The DS18B20 itself measures -55 to 125 °C. */
    private function validTemperature(?float $celsius): ?float
    {
        return $celsius !== null && $celsius >= -55 && $celsius <= 125 ? round($celsius, 2) : null;
    }
}
