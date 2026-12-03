<?php

declare(strict_types=1);

namespace App\Filament\Resources\SensorReadings\Tables;

use App\Enums\SignalQuality;
use App\Filament\Support\Display;
use App\Models\SensorReading;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class ReadingsTable
{
    /**
     * @return list<Column>
     */
    public static function columns(bool $withSensor = true): array
    {
        return [
            ...($withSensor ? [
                TextColumn::make('sensor.name')->label(__('Sensor'))->searchable(),
                TextColumn::make('sensor.location.name')->label(__('Location'))->placeholder('—'),
            ] : []),
            TextColumn::make('distance_mm')->label(__('Distance'))->numeric()->suffix(' '.__('mm'))->sortable()->placeholder('—'),
            TextColumn::make('distance_status')->label(__('Measurement'))->badge()->placeholder('—'),
            TextColumn::make('fill_percentage')->label(__('Fill'))->numeric(decimalPlaces: 1)->suffix('%')->sortable()->placeholder('—'),
            TextColumn::make('battery_v')->label(__('Battery'))->badge()
                ->formatStateUsing(fn (string|float $state): ?string => Display::batteryPercent($state))
                ->description(fn (SensorReading $record): ?string => Display::volts($record->battery_v))
                ->color(fn (SensorReading $record): string => Display::batteryColor($record->battery_v))
                ->placeholder('—'),
            TextColumn::make('signal')->label(__('Signal'))->badge()->placeholder('—')
                ->state(fn (SensorReading $record): ?SignalQuality => SignalQuality::fromLink($record->rssi, $record->snr))
                ->description(fn (SensorReading $record): ?string => Display::signalNumbers($record->rssi, $record->snr)),
            TextColumn::make('received_at')->label(__('Received at'))->dateTime('Y-m-d H:i:s')->sortable(),
        ];
    }

    /** Whole days as the user sees them, compared against the UTC values in the database. */
    public static function dateRangeFilter(): Filter
    {
        return Filter::make('received')
            ->schema([
                DatePicker::make('from')->label(__('From')),
                DatePicker::make('until')->label(__('Until')),
            ])
            ->query(function (Builder $query, array $data): Builder {
                $day = fn (string $date): Carbon => Carbon::parse($date, FilamentTimezone::get())->startOfDay();

                return $query
                    ->when($data['from'] ?? null, fn (Builder $query, string $from): Builder => $query
                        ->where('received_at', '>=', $day($from)->utc()))
                    ->when($data['until'] ?? null, fn (Builder $query, string $until): Builder => $query
                        ->where('received_at', '<', $day($until)->addDay()->utc()));
            });
    }
}
