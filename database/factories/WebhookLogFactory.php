<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\WebhookLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebhookLog>
 */
class WebhookLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $devEui = fake()->regexify('A84041[0-9A-F]{10}');

        return [
            'dev_eui' => $devEui,
            'status_code' => 200,
            'payload' => ['end_device_ids' => ['dev_eui' => $devEui]],
            'error_message' => null,
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status_code' => 422,
            'error_message' => 'The end_device_ids.dev_eui field is required.',
        ]);
    }
}
