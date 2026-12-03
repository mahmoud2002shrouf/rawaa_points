<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Support\Carbon;

final readonly class TrendPoint
{
    public function __construct(
        public Carbon $at,
        public float $value,
    ) {}
}
