<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SensorStatus;
use App\Models\Location;
use App\Models\Sensor;
use App\Models\SensorReading;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensorModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dev_eui_is_stored_uppercase_and_must_be_unique(): void
    {
        $sensor = Sensor::factory()->create(['dev_eui' => ' a840416fb662ed49 ']);

        $this->assertSame('A840416FB662ED49', $sensor->refresh()->dev_eui);

        $this->expectException(UniqueConstraintViolationException::class);
        Sensor::factory()->create(['dev_eui' => 'A840416FB662ED49']);
    }

    public function test_a_new_sensor_gets_the_default_model_and_status(): void
    {
        $sensor = Sensor::create(['name' => 'Bare', 'dev_eui' => 'A840416FB662ED49'])->refresh();

        $this->assertSame('DDS75-LB2', $sensor->model);
        $this->assertSame(SensorStatus::Active, $sensor->status);
        $this->assertFalse($sensor->isOnline());
        $this->assertFalse($sensor->hasLowBattery());
    }

    public function test_online_and_low_battery_scopes(): void
    {
        $healthy = Sensor::factory()->create();
        $offline = Sensor::factory()->offline()->create();
        $low = Sensor::factory()->lowBattery()->create();
        Sensor::factory()->neverSeen()->create();

        $this->assertEqualsCanonicalizing([$healthy->id, $low->id], Sensor::query()->online()->pluck('id')->all());
        $this->assertSame([$low->id], Sensor::query()->lowBattery()->pluck('id')->all());
        $this->assertFalse($offline->isOnline());
        $this->assertTrue($low->hasLowBattery());
    }

    public function test_deleting_a_location_keeps_its_sensors(): void
    {
        $location = Location::factory()->create();
        $sensor = Sensor::factory()->for($location)->create();

        $location->delete();

        $this->assertNull($sensor->refresh()->location_id);
    }

    public function test_deleting_a_sensor_removes_its_readings(): void
    {
        $reading = SensorReading::factory()->create();

        $reading->sensor->delete();

        $this->assertDatabaseCount('sensor_readings', 0);
    }

    public function test_readings_keep_microseconds_and_reject_a_redelivery(): void
    {
        $sensor = Sensor::factory()->create();
        $first = SensorReading::factory()->for($sensor)->create(['received_at' => '2026-12-01 10:00:00.123456']);
        SensorReading::factory()->for($sensor)->create(['received_at' => '2026-12-01 10:00:00.123457']);
        $whole = SensorReading::factory()->for($sensor)->create(['received_at' => '2026-12-01 11:00:00']);

        $this->assertSame('123456', $first->refresh()->received_at->format('u'));
        $this->assertSame('11:00:00', $whole->refresh()->received_at->format('H:i:s'));

        $this->expectException(UniqueConstraintViolationException::class);
        SensorReading::factory()->for($sensor)->create(['received_at' => '2026-12-01 10:00:00.123456']);
    }

    public function test_the_demo_seeder_builds_data_once(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseCount('locations', 3);
        $this->assertDatabaseCount('sensors', 6);
        $this->assertDatabaseCount('sensor_readings', 6 * 169);
        $this->assertSame(5, Sensor::query()->online()->count());
        $this->assertSame(1, Sensor::query()->lowBattery()->count());
    }
}
