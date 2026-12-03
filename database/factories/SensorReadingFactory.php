<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Sensor;
use App\Models\SensorReading;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SensorReading>
 */
class SensorReadingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $distance = fake()->numberBetween(300, 2900);
        $battery = fake()->randomFloat(2, 3.3, 3.6);

        return [
            'sensor_id' => Sensor::factory(),
            'distance_mm' => $distance,
            'fill_percentage' => round((3000 - $distance) / 3000 * 100, 2),
            'battery_v' => $battery,
            'temperature_c' => fake()->randomFloat(2, 10, 35),
            'rssi' => fake()->numberBetween(-115, -60),
            'snr' => fake()->randomFloat(2, -5, 10),
            'f_cnt' => fake()->numberBetween(1, 10000),
            'raw_payload' => ['uplink_message' => ['f_port' => 2]],
            'decoded_payload' => ['Bat' => $battery, 'Distance' => $distance],
            'received_at' => now()->subSeconds(fake()->unique()->numberBetween(1, 604800)),
        ];
    }
}
