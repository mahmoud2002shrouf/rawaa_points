<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Sensor;
use App\Models\SensorReading;
use App\Services\BatteryLevel;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SensorStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $lowBattery = Sensor::query()->lowBattery()->count();
        // "Today" starts at midnight where the user is, not in UTC.
        $today = now(FilamentTimezone::get())->startOfDay()->utc();

        return [
            Stat::make(__('Total sensors'), Sensor::query()->count())
                ->icon(Heroicon::OutlinedSignal),
            Stat::make(__('Online sensors'), Sensor::query()->online()->count())
                ->description(__('Seen in the last :hours hours', ['hours' => config()->integer('rawaa.online_within_hours')]))
                ->icon(Heroicon::OutlinedWifi),
            Stat::make(__('Low battery sensors'), $lowBattery)
                ->description(__('Below :percent% (:volts V)', [
                    'percent' => app(BatteryLevel::class)->percentage(config()->float('rawaa.low_battery_volts')),
                    'volts' => config()->float('rawaa.low_battery_volts'),
                ]))
                ->color($lowBattery > 0 ? 'danger' : 'success')
                ->icon(Heroicon::OutlinedBolt),
            Stat::make(__('Readings today'), SensorReading::query()->where('received_at', '>=', $today)->count())
                ->icon(Heroicon::OutlinedChartBar),
        ];
    }
}
