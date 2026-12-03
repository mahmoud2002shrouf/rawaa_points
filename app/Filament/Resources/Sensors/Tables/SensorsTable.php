<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sensors\Tables;

use App\Enums\SignalQuality;
use App\Filament\Support\Display;
use App\Models\Sensor;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;

final class SensorsTable
{
    /**
     * @return list<Column>
     */
    public static function columns(bool $withLocation = true): array
    {
        return [
            TextColumn::make('name')->label(__('Name'))->searchable()->sortable(),
            TextColumn::make('dev_eui')->label(__('DevEUI'))->searchable()->copyable()->fontFamily('mono')
                ->formatStateUsing(fn (string $state): ?string => Display::ltr($state)),
            ...($withLocation ? [
                TextColumn::make('location.name')->label(__('Location'))->sortable()->placeholder('—'),
            ] : []),
            TextColumn::make('status')->label(__('Status'))->badge(),
            TextColumn::make('connectivity')->label(__('Connection'))->badge()
                ->state(fn (Sensor $record): string => $record->isOnline() ? __('Online') : __('Offline'))
                ->color(fn (Sensor $record): string => $record->isOnline() ? 'success' : 'danger'),
            TextColumn::make('last_distance_mm')->label(__('Last distance'))->numeric()->suffix(' '.__('mm'))->sortable()->placeholder('—'),
            TextColumn::make('last_distance_status')->label(__('Measurement'))->badge()->placeholder('—'),
            TextColumn::make('fill')->label(__('Fill'))
                ->state(fn (Sensor $record): ?float => $record->fillPercentage())
                ->numeric(decimalPlaces: 1)->suffix('%')->placeholder('—'),
            TextColumn::make('last_battery_v')->label(__('Battery'))->badge()
                ->formatStateUsing(fn (string|float $state): ?string => Display::batteryPercent($state))
                ->description(fn (Sensor $record): ?string => Display::volts($record->last_battery_v))->sortable()
                ->color(fn (Sensor $record): string => Display::batteryColor($record->last_battery_v))
                ->placeholder('—'),
            TextColumn::make('signal')->label(__('Signal'))->badge()->placeholder('—')
                ->state(fn (Sensor $record): ?SignalQuality => SignalQuality::fromLink($record->last_rssi, $record->last_snr))
                ->description(fn (Sensor $record): ?string => Display::signalNumbers($record->last_rssi, $record->last_snr)),
            TextColumn::make('last_seen_at')->label(__('Last seen'))->since()->dateTimeTooltip()->sortable()->placeholder(__('Never')),
        ];
    }
}
