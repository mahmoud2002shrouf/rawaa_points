<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\BatteryLevel;
use Illuminate\Support\HtmlString;

/** Presentation rules shared by the resources. */
final class Display
{
    public static function batteryColor(float|string|null $volts): string
    {
        if ($volts === null) {
            return 'gray';
        }

        return match (true) {
            (float) $volts < config()->float('rawaa.low_battery_volts') => 'danger',
            (float) $volts <= config()->float('rawaa.fair_battery_volts') => 'warning',
            default => 'success',
        };
    }

    public static function batteryPercent(float|string|null $volts): ?string
    {
        $percentage = app(BatteryLevel::class)->percentage($volts);

        return $percentage === null ? null : self::ltr($percentage.'%');
    }

    public static function volts(float|string|null $volts): ?string
    {
        return $volts === null ? null : $volts.' '.__('V');
    }

    /** The measured numbers behind a signal rating. */
    public static function signalNumbers(?int $rssi, float|string|null $snr): ?string
    {
        if ($rssi === null && $snr === null) {
            return null;
        }

        return self::ltr(($rssi ?? '—').' dBm / '.($snr ?? '—').' dB');
    }

    /**
     * Keeps identifiers and signed numbers in left-to-right order inside right-to-left text,
     * where "-80" would otherwise show as "80-" and a DevEUI starting with digits gets reshuffled.
     */
    public static function ltr(string|int|float|null $value): ?string
    {
        return $value === null ? null : "\u{2066}{$value}\u{2069}";
    }

    /**
     * Payloads come from outside the application, so everything is escaped.
     *
     * @param  array<array-key, mixed>|null  $payload
     */
    public static function json(?array $payload): ?HtmlString
    {
        if ($payload === null) {
            return null;
        }

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return new HtmlString('<pre dir="ltr" style="text-align: left; white-space: pre-wrap; word-break: break-all; font-size: 0.8rem;">'.e($json).'</pre>');
    }
}
