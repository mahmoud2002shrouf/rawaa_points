<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locations\Schemas;

use App\Filament\Forms\MapPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/** Used by the location pages and by the "new location" window of the sensor form. */
final class LocationForm
{
    /**
     * @return list<Component>
     */
    public static function components(): array
    {
        return [
            TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
            TextInput::make('address')->label(__('Address'))->maxLength(255),
            MapPicker::make('map')->label(__('Position on the map')),
            TextInput::make('latitude')->label(__('Latitude'))
                ->numeric()->minValue(-90)->maxValue(90)->requiredWith('longitude'),
            TextInput::make('longitude')->label(__('Longitude'))
                ->numeric()->minValue(-180)->maxValue(180)->requiredWith('latitude'),
            Textarea::make('description')->label(__('Description'))->rows(3)->maxLength(2000)->columnSpanFull(),
        ];
    }
}
