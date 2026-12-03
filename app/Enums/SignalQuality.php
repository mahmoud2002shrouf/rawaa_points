<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** How good the radio link between a sensor and the gateway was. */
enum SignalQuality: string implements HasColor, HasLabel
{
    case Excellent = 'excellent';
    case Acceptable = 'acceptable';
    case Weak = 'weak';

    /** The worse of strength (RSSI, dBm) and clarity (SNR, dB) decides. Null when neither is known. */
    public static function fromLink(?int $rssi, float|string|null $snr): ?self
    {
        $strength = match (true) {
            $rssi === null => null,
            $rssi >= -100 => self::Excellent,
            $rssi >= -115 => self::Acceptable,
            default => self::Weak,
        };

        $clarity = match (true) {
            $snr === null => null,
            (float) $snr > 5 => self::Excellent,
            (float) $snr >= -15 => self::Acceptable,
            default => self::Weak,
        };

        foreach ([self::Weak, self::Acceptable, self::Excellent] as $quality) {
            if ($strength === $quality || $clarity === $quality) {
                return $quality;
            }
        }

        return null;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Excellent => __('Excellent'),
            self::Acceptable => __('Fair'),
            self::Weak => __('Weak'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Excellent => 'success',
            self::Acceptable => 'warning',
            self::Weak => 'danger',
        };
    }
}
