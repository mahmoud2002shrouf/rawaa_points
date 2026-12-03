<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SignalQuality;
use App\Filament\Resources\SensorReadings\Pages\ListSensorReadings;
use App\Filament\Resources\SensorReadings\SensorReadingResource;
use App\Filament\Resources\Sensors\Pages\ListSensors;
use App\Filament\Support\Display;
use App\Models\Sensor;
use App\Models\SensorReading;
use App\Models\User;
use App\Services\BatteryLevel;
use App\Services\LocationMarkers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BatteryAndSignalTest extends TestCase
{
    use RefreshDatabase;

    public function test_voltage_becomes_a_percentage_within_bounds(): void
    {
        $level = app(BatteryLevel::class);

        $this->assertSame([0, 0, 22, 67, 100, 100, 100, null], array_map($level->percentage(...), [2.0, 2.9, '3.0', 3.2, 3.35, 3.362, 3.6, null]));
    }

    public function test_the_battery_colour_follows_the_voltage(): void
    {
        $this->assertSame(
            ['danger', 'warning', 'warning', 'success', 'gray'],
            array_map(Display::batteryColor(...), [2.99, '3.00', 3.2, 3.21, null]),
        );
    }

    public function test_a_reversed_battery_range_is_reported(): void
    {
        config()->set('rawaa.battery.full_volts', 2.0);

        $this->expectException(LogicException::class);
        app(BatteryLevel::class)->percentage(3.0);
    }

    #[DataProvider('links')]
    public function test_the_worse_of_strength_and_clarity_rates_the_signal(?int $rssi, ?float $snr, ?SignalQuality $expected): void
    {
        $this->assertSame($expected, SignalQuality::fromLink($rssi, $snr));
    }

    /**
     * @return array<string, array{?int, ?float, ?SignalQuality}>
     */
    public static function links(): array
    {
        return [
            'strong and clear' => [-82, 13.0, SignalQuality::Excellent],
            'edge of excellent' => [-100, 5.1, SignalQuality::Excellent],
            'strong but noisy' => [-82, -3.0, SignalQuality::Acceptable],
            'faint' => [-110, 9.0, SignalQuality::Acceptable],
            'very faint' => [-121, 9.0, SignalQuality::Weak],
            'drowned' => [-90, -16.0, SignalQuality::Weak],
            'strength only' => [-90, null, SignalQuality::Excellent],
            'nothing' => [null, null, null],
        ];
    }

    public function test_the_panel_shows_percentages_and_ratings(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sensor = Sensor::factory()->create(['last_battery_v' => 3.36, 'last_rssi' => -85, 'last_snr' => 13.5]);
        $reading = SensorReading::factory()->for($sensor)->create(['battery_v' => 3.36, 'rssi' => -118, 'snr' => 2]);

        Livewire::test(ListSensors::class)->assertSee('100%')->assertSee('3.36 V')->assertSee('Excellent');
        Livewire::test(ListSensorReadings::class)->assertSee('100%')->assertSee('Weak')->assertSee('-118 dBm');
        $this->get(SensorReadingResource::getUrl('view', ['record' => $reading]))->assertOk()->assertSee('3.36 V');

        $this->assertStringContainsString('100%', app(LocationMarkers::class)->all()[0]['sensors'][0]['details']);
    }
}
