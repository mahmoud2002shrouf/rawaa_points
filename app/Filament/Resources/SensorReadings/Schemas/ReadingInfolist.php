<?php

declare(strict_types=1);

namespace App\Filament\Resources\SensorReadings\Schemas;

use App\Filament\Support\Display;
use App\Models\SensorReading;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;

final class ReadingInfolist
{
    /**
     * @return list<Component>
     */
    public static function components(): array
    {
        return [
            Section::make(__('Reading'))->columns(2)->columnSpanFull()->schema([
                TextEntry::make('sensor.name')->label(__('Sensor')),
                TextEntry::make('sensor.location.name')->label(__('Location'))->placeholder('—'),
                TextEntry::make('received_at')->label(__('Received at'))->dateTime('Y-m-d H:i:s'),
                TextEntry::make('f_cnt')->label(__('Frame counter'))->placeholder('—'),
                TextEntry::make('distance_mm')->label(__('Distance'))->numeric()->suffix(' '.__('mm'))->placeholder('—'),
                TextEntry::make('fill_percentage')->label(__('Fill'))->suffix('%')->placeholder('—'),
                TextEntry::make('battery_v')->label(__('Battery'))->badge()->suffix(' '.__('V'))
                    ->color(fn (SensorReading $record): string => Display::batteryColor($record->battery_v))
                    ->placeholder('—'),
                TextEntry::make('temperature_c')->label(__('Temperature'))
                    ->formatStateUsing(fn (string|int|float $state): ?string => Display::ltr($state.' °C'))->placeholder('—'),
                TextEntry::make('rssi')->label(__('RSSI'))
                    ->formatStateUsing(fn (string|int|float $state): ?string => Display::ltr($state.' dBm'))->placeholder('—'),
                TextEntry::make('snr')->label(__('SNR'))
                    ->formatStateUsing(fn (string|int|float $state): ?string => Display::ltr($state.' dB'))->placeholder('—'),
            ]),
            Section::make(__('Decoded payload'))->columnSpanFull()->collapsible()->schema([
                TextEntry::make('decoded_payload')->hiddenLabel()
                    ->state(fn (SensorReading $record) => Display::json($record->decoded_payload))
                    ->placeholder(__('TTN sent no decoded payload; the values were decoded from the raw frame.')),
            ]),
            Section::make(__('Raw payload'))->columnSpanFull()->collapsible()->schema([
                TextEntry::make('raw_payload')->hiddenLabel()
                    ->state(fn (SensorReading $record) => Display::json($record->raw_payload)),
            ]),
        ];
    }
}
