<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** What the distance part of one measurement means. Only a valid one has a distance. */
enum DistanceStatus: string implements HasColor, HasLabel
{
    case Valid = 'valid';
    case BlindZone = 'blind_zone';
    case NoEcho = 'no_echo';
    case SensorMissing = 'sensor_missing';
    case OutOfRange = 'out_of_range';

    public function isFault(): bool
    {
        return match ($this) {
            self::Valid, self::BlindZone => false,
            self::NoEcho, self::SensorMissing, self::OutOfRange => true,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Valid => __('Normal'),
            self::BlindZone => __('Full (blind zone)'),
            self::NoEcho => __('No echo, check the sensor'),
            self::SensorMissing => __('Ultrasonic probe not detected'),
            self::OutOfRange => __('Out of range'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::BlindZone => 'info',
            self::NoEcho, self::SensorMissing => 'danger',
            self::OutOfRange => 'warning',
        };
    }
}
