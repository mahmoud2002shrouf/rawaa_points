<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Support\HtmlString;

/** Presentation rules shared by the resources. */
final class Display
{
    public static function batteryColor(float|string|null $volts): string
    {
        if ($volts === null) {
            return 'gray';
        }

        return (float) $volts < config()->float('rawaa.low_battery_volts') ? 'danger' : 'success';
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
