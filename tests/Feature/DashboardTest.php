<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TrendMetric;
use App\Enums\TrendPeriod;
use App\Filament\Widgets\LatestReadings;
use App\Filament\Widgets\LevelTrendChart;
use App\Filament\Widgets\SensorStats;
use App\Models\Sensor;
use App\Models\SensorReading;
use App\Models\User;
use App\Services\ReadingTrend;
use Filament\Forms\Components\Select;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 12:00:00');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_the_dashboard_renders_with_and_without_data(): void
    {
        $this->get('/admin')->assertOk();
        Livewire::test(LevelTrendChart::class)->assertSee('No sensors yet.');
        Livewire::test(LatestReadings::class)->assertSee('No readings yet');

        SensorReading::factory()->create();

        $this->get('/admin')->assertOk();
    }

    public function test_stats_count_sensors_and_todays_readings(): void
    {
        $healthy = Sensor::factory()->create();
        Sensor::factory()->offline()->create();
        Sensor::factory()->neverSeen()->create();
        Sensor::factory()->lowBattery()->create();

        SensorReading::factory()->for($healthy)->create(['received_at' => '2026-03-10 00:00:00']);
        SensorReading::factory()->for($healthy)->create(['received_at' => '2026-03-09 22:00:00']);
        SensorReading::factory()->for($healthy)->create(['received_at' => '2026-03-09 20:00:00']);

        $this->assertSame([4, 2, 1, 1], $this->statValues());

        // In Amman (UTC+3) the day started at 21:00 UTC, so the 22:00 reading is today's too.
        FilamentTimezone::set('Asia/Amman');

        $this->assertSame([4, 2, 1, 2], $this->statValues());
    }

    public function test_the_day_trend_plots_each_reading_of_one_sensor_oldest_first(): void
    {
        $sensor = Sensor::factory()->create();
        $this->reading($sensor, '2026-03-10 11:00:00', 900);
        $this->reading($sensor, '2026-03-10 09:00:00', 700);
        $this->reading($sensor, '2026-03-10 10:00:00', null);
        $this->reading($sensor, '2026-03-08 10:00:00', 500);
        $this->reading(Sensor::factory()->create(), '2026-03-10 11:00:00', 1);

        $points = app(ReadingTrend::class)->points($sensor, TrendMetric::Distance, TrendPeriod::Day);

        $this->assertSame([700.0, 900.0], array_column($points, 'value'));
    }

    public function test_longer_periods_are_averaged_per_bucket(): void
    {
        $sensor = Sensor::factory()->create();
        $this->reading($sensor, '2026-03-09 08:10:00', 1000);
        $this->reading($sensor, '2026-03-09 08:50:00', 2000);
        $this->reading($sensor, '2026-03-09 09:10:00', 400);

        $week = app(ReadingTrend::class)->points($sensor, TrendMetric::Distance, TrendPeriod::Week);
        $month = app(ReadingTrend::class)->points($sensor, TrendMetric::Distance, TrendPeriod::Month);

        $this->assertSame([1500.0, 400.0], array_column($week, 'value'));
        $this->assertSame('2026-03-09 08:00:00', $week[0]->at->format('Y-m-d H:i:s'));
        $this->assertSame([1133.33], array_column($month, 'value'));
    }

    public function test_the_chart_follows_its_filters(): void
    {
        $recent = Sensor::factory()->create(['last_seen_at' => now()]);
        $other = Sensor::factory()->create(['last_seen_at' => now()->subDay()]);
        $this->reading($recent, '2026-03-10 11:00:00', 900);
        SensorReading::factory()->for($other)->create(['received_at' => '2026-03-10 11:30:00', 'fill_percentage' => 42.5]);

        $chart = Livewire::test(LevelTrendChart::class);
        $this->assertSame([900.0], $this->chartData($chart->instance())['datasets'][0]['data']);

        FilamentTimezone::set('Asia/Amman');
        $chart->set('filters.sensor', (string) $other->id)
            ->set('filters.metric', 'fill')
            ->set('filters.period', 'day')
            ->assertSee($other->name);

        $data = $this->chartData($chart->instance());
        $this->assertSame([42.5], $data['datasets'][0]['data']);
        $this->assertSame(['03-10 14:30'], $data['labels']);
    }

    public function test_the_sensor_picker_ships_its_options_with_the_page(): void
    {
        $sensor = Sensor::factory()->create();

        $chart = Livewire::test(LevelTrendChart::class)->instance();
        $this->assertInstanceOf(LevelTrendChart::class, $chart);
        $picker = $chart->getFiltersForm()->getComponents()[0];

        // Options fetched on opening came back empty in the browser, so they must not be dynamic.
        $this->assertInstanceOf(Select::class, $picker);
        $this->assertFalse($picker->hasDynamicOptions());
        $this->assertSame([$sensor->id => $sensor->name], $picker->getOptions());
    }

    public function test_latest_readings_shows_the_ten_newest(): void
    {
        $sensor = Sensor::factory()->create();
        $readings = collect(range(1, 12))->map(fn (int $hoursAgo): SensorReading => SensorReading::factory()
            ->for($sensor)->create(['received_at' => now()->subHours($hoursAgo)]));

        $widget = Livewire::test(LatestReadings::class)
            ->assertCanSeeTableRecords($readings->take(10), inOrder: true)
            ->assertCanNotSeeTableRecords($readings->skip(10));

        // assertCountTableRecords() ignores the query's limit, so count what is actually listed.
        $table = $widget->instance();
        $this->assertInstanceOf(LatestReadings::class, $table);
        $this->assertCount(10, $table->getTableRecords());
    }

    private function reading(Sensor $sensor, string $receivedAt, ?int $distance): SensorReading
    {
        return SensorReading::factory()->for($sensor)->create(['received_at' => $receivedAt, 'distance_mm' => $distance]);
    }

    /**
     * @return list<mixed>
     */
    private function statValues(): array
    {
        /** @var list<Stat> $stats */
        $stats = (new ReflectionMethod(SensorStats::class, 'getStats'))->invoke(new SensorStats);

        return array_map(fn (Stat $stat): mixed => $stat->getValue(), $stats);
    }

    /**
     * @return array{datasets: list<array{data: list<float>}>, labels: list<string>}
     */
    private function chartData(object $chart): array
    {
        return (new ReflectionMethod(LevelTrendChart::class, 'getData'))->invoke($chart);
    }
}
