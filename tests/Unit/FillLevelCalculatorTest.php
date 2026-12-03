<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FillLevelCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FillLevelCalculatorTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_it_calculates_the_fill_percentage(?int $distance, ?int $height, ?float $expected): void
    {
        $this->assertSame($expected, (new FillLevelCalculator)->percentage($distance, $height));
    }

    /**
     * @return array<string, array{?int, ?int, ?float}>
     */
    public static function cases(): array
    {
        return [
            'half full' => [1500, 3000, 50.0],
            'rounded to two decimals' => [1000, 3000, 66.67],
            'empty' => [3000, 3000, 0.0],
            'deeper than the tank is clamped' => [3500, 3000, 0.0],
            'sensor at the surface' => [0, 3000, 100.0],
            'no distance' => [null, 3000, null],
            'no tank height' => [1500, null, null],
            'zero tank height' => [1500, 0, null],
        ];
    }
}
