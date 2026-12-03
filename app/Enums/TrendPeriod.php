<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Carbon;

enum TrendPeriod: string implements HasLabel
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';

    public function getLabel(): string
    {
        return match ($this) {
            self::Day => __('Last 24 hours'),
            self::Week => __('Last 7 days'),
            self::Month => __('Last 30 days'),
        };
    }

    public function start(): Carbon
    {
        return match ($this) {
            self::Day => now()->subDay(),
            self::Week => now()->subWeek(),
            self::Month => now()->subDays(30),
        };
    }

    /** PostgreSQL interval over which readings are averaged; null plots every reading. */
    public function bucket(): ?string
    {
        return match ($this) {
            self::Day => null,
            self::Week => '1 hour',
            self::Month => '6 hours',
        };
    }
}
