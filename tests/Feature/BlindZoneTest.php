<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DistanceStatus;
use App\Filament\Resources\Sensors\Pages\CreateSensor;
use App\Filament\Resources\Sensors\Pages\ListSensors;
use App\Models\Sensor;
use App\Models\SensorReading;
use App\Models\User;
use App\Services\LocationMarkers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class BlindZoneTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-webhook-secret';

    private Sensor $sensor;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.ttn.webhook_secret', self::SECRET);
        $this->travelTo('2026-03-10 12:00:00');
        $this->sensor = Sensor::factory()->neverSeen()->create(['tank_height_mm' => 2300, 'sensor_offset_mm' => 300]);
    }

    public function test_the_gap_above_the_tank_is_left_out_of_the_fill_level(): void
    {
        $reading = $this->deliver(1300, '10:00');

        $this->assertSame(DistanceStatus::Valid, $reading->distance_status);
        $this->assertSame('50.00', $reading->fill_percentage);
        $this->assertSame('100.00', $this->deliver(300, '10:20')->fill_percentage);
    }

    public function test_no_echo_after_a_close_reading_means_full_and_stays_full(): void
    {
        $this->deliver(350, '10:00');

        foreach (['10:20', '10:40'] as $time) {
            $reading = $this->deliver(0, $time);

            $this->assertSame(DistanceStatus::BlindZone, $reading->distance_status);
            $this->assertNull($reading->distance_mm);
            $this->assertSame('100.00', $reading->fill_percentage);
        }

        $this->assertSame(100.0, $this->sensor->refresh()->fillPercentage());
    }

    public function test_no_echo_without_a_recent_close_reading_is_a_fault(): void
    {
        $this->assertSame(DistanceStatus::NoEcho, $this->deliver(0, '08:00')->distance_status);

        $this->deliver(1888, '09:00');
        $reading = $this->deliver(0, '09:20');

        $this->assertSame(DistanceStatus::NoEcho, $reading->distance_status);
        $this->assertNull($reading->fill_percentage);
        $this->assertNull($this->sensor->refresh()->fillPercentage());

        $marker = app(LocationMarkers::class)->all();
        $this->assertSame([], array_filter($marker, fn (array $pin): bool => $pin['state'] === 'ok' && $pin['sensors'] !== []));
    }

    public function test_an_old_close_reading_does_not_vouch_for_a_full_tank(): void
    {
        $this->deliver(350, '10:00', '2026-03-08');

        $this->assertSame(DistanceStatus::NoEcho, $this->deliver(0, '10:00')->distance_status);
    }

    public function test_a_short_distance_is_full_and_a_long_one_is_out_of_range(): void
    {
        $this->assertSame(DistanceStatus::BlindZone, $this->deliver(150, '10:00')->distance_status);
        $this->assertSame(DistanceStatus::OutOfRange, $this->deliver(8000, '10:20')->distance_status);
    }

    public function test_a_missing_probe_is_never_taken_for_a_full_tank(): void
    {
        $this->deliver(350, '10:00');

        $this->assertSame(DistanceStatus::SensorMissing, $this->deliver(0, '10:20', flag: 0)->distance_status);
    }

    public function test_the_panel_shows_the_state_and_checks_the_gap(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->deliver(0, '10:00');

        Livewire::test(ListSensors::class)->assertSee(DistanceStatus::NoEcho->getLabel());

        Livewire::test(CreateSensor::class)
            ->fillForm(['name' => 'Roof', 'dev_eui' => 'A840410000000009', 'tank_height_mm' => 300, 'sensor_offset_mm' => 300])
            ->call('create')
            ->assertHasFormErrors(['sensor_offset_mm']);

        Livewire::test(CreateSensor::class)
            ->fillForm(['name' => 'Roof', 'dev_eui' => 'A840410000000009', 'sensor_offset_mm' => null])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(0, Sensor::query()->where('name', 'Roof')->sole()->sensor_offset_mm);
    }

    private function deliver(int $distance, string $time, string $date = '2026-03-10', int $flag = 1): SensorReading
    {
        $frame = base64_encode(pack('nnCnC', 3362, $distance, 0, 0x0CCC, $flag));

        $this->postJson('/api/lorawan/webhook', [
            'end_device_ids' => ['dev_eui' => $this->sensor->dev_eui],
            'received_at' => Carbon::parse("{$date} {$time}", 'UTC')->toIso8601ZuluString(),
            'uplink_message' => ['f_port' => 2, 'frm_payload' => $frame],
        ], ['X-TTN-Secret' => self::SECRET])->assertOk();

        return SensorReading::query()->latest('id')->firstOrFail();
    }
}
