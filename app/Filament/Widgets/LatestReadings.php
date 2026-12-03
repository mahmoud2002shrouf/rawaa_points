<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\SignalQuality;
use App\Filament\Resources\SensorReadings\SensorReadingResource;
use App\Filament\Support\Display;
use App\Models\SensorReading;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestReadings extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Latest readings'))
            ->query(SensorReading::query()->with('sensor.location')->latest('received_at')->limit(10))
            ->columns([
                TextColumn::make('sensor.name')->label(__('Sensor')),
                TextColumn::make('sensor.location.name')->label(__('Location'))->placeholder('—'),
                TextColumn::make('distance_mm')->label(__('Distance'))->numeric()->suffix(' '.__('mm'))->placeholder('—'),
                TextColumn::make('distance_status')->label(__('Measurement'))->badge()->placeholder('—'),
                TextColumn::make('battery_v')->label(__('Battery'))->badge()
                    ->formatStateUsing(fn (string|float $state): ?string => Display::batteryPercent($state))
                    ->description(fn (SensorReading $record): ?string => Display::volts($record->battery_v))
                    ->color(fn (SensorReading $record): string => Display::batteryColor($record->battery_v))
                    ->placeholder('—'),
                TextColumn::make('signal')->label(__('Signal'))->badge()->placeholder('—')
                    ->state(fn (SensorReading $record): ?SignalQuality => SignalQuality::fromLink($record->rssi, $record->snr))
                    ->description(fn (SensorReading $record): ?string => Display::signalNumbers($record->rssi, $record->snr)),
                TextColumn::make('received_at')->label(__('Received'))->since()->dateTimeTooltip(),
            ])
            ->recordUrl(fn (SensorReading $record): string => SensorReadingResource::getUrl('view', ['record' => $record]))
            ->paginated(false)
            ->poll('60s')
            ->emptyStateHeading(__('No readings yet'));
    }
}
