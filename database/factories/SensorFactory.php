<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SensorStatus;
use App\Models\Location;
use App\Models\Sensor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sensor>
 */
class SensorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'name' => 'Sensor '.fake()->unique()->numberBetween(1, 100000),
            'dev_eui' => fake()->unique()->regexify('A84041[0-9A-F]{10}'),
            'model' => 'DDS75-LB2',
            'tank_height_mm' => 3000,
            'status' => SensorStatus::Active,
            'last_distance_mm' => fake()->numberBetween(300, 2900),
            'last_battery_v' => fake()->randomFloat(2, 3.3, 3.6),
            'last_rssi' => fake()->numberBetween(-115, -60),
            'last_snr' => fake()->randomFloat(2, -5, 10),
            'last_seen_at' => now()->subMinutes(fake()->numberBetween(1, 60)),
        ];
    }

    public function neverSeen(): static
    {
        return $this->state(fn (): array => [
            'last_distance_mm' => null,
            'last_battery_v' => null,
            'last_rssi' => null,
            'last_snr' => null,
            'last_seen_at' => null,
        ]);
    }

    public function offline(): static
    {
        return $this->state(fn (): array => ['last_seen_at' => now()->subDays(3)]);
    }

    public function lowBattery(): static
    {
        return $this->state(fn (): array => ['last_battery_v' => 3.05]);
    }

    public function maintenance(): static
    {
        return $this->state(fn (): array => ['status' => SensorStatus::Maintenance]);
    }
}
