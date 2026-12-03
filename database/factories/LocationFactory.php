<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Tank site '.fake()->unique()->numberBetween(1, 100000),
            'description' => fake()->sentence(),
            'address' => fake()->streetAddress(),
            'latitude' => fake()->latitude(29.5, 32.5),
            'longitude' => fake()->longitude(35.0, 37.0),
        ];
    }
}
