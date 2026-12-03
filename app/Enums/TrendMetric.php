<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TrendMetric: string implements HasLabel
{
    case Distance = 'distance';
    case Fill = 'fill';

    public function getLabel(): string
    {
        return match ($this) {
            self::Distance => __('Distance (mm)'),
            self::Fill => __('Fill level (%)'),
        };
    }

    public function column(): string
    {
        return match ($this) {
            self::Distance => 'distance_mm',
            self::Fill => 'fill_percentage',
        };
    }
}
