<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sensors\Schemas;

use App\Enums\SensorStatus;
use App\Filament\Resources\Locations\Schemas\LocationForm;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;

final class SensorForm
{
    /**
     * @return list<Component>
     */
    public static function components(bool $withLocation = true): array
    {
        $normalise = fn (?string $state): string => strtoupper(trim((string) $state));

        return [
            TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
            TextInput::make('dev_eui')->label(__('DevEUI'))
                ->required()
                // Validate what will be stored, so a lowercase duplicate is caught here and not by the database.
                ->mutateStateForValidationUsing($normalise)
                ->dehydrateStateUsing($normalise)
                ->regex('/^[0-9A-F]{16}$/')
                ->validationMessages(['regex' => __('The DevEUI must be 16 hexadecimal characters.')])
                ->unique(table: 'sensors', column: 'dev_eui')
                ->extraInputAttributes(['dir' => 'ltr', 'style' => 'text-transform: uppercase']),
            TextInput::make('model')->label(__('Model'))->required()->default('DDS75-LB2')->maxLength(255),
            ...($withLocation ? [
                Select::make('location_id')->label(__('Location'))
                    ->relationship('location', 'name')->searchable()->preload()
                    // A location is created or moved on the map without leaving the sensor.
                    ->createOptionForm(LocationForm::components())
                    ->createOptionAction(fn (Action $action): Action => $action
                        ->modalHeading(__('New location'))->modalWidth(Width::ThreeExtraLarge))
                    ->editOptionForm(LocationForm::components())
                    ->editOptionAction(fn (Action $action): Action => $action
                        ->modalHeading(__('Edit location'))->modalWidth(Width::ThreeExtraLarge))
                    ->helperText(__('Use + to add a location from the map or from where you are now.')),
            ] : []),
            TextInput::make('tank_height_mm')->label(__('Tank height'))
                ->integer()->minValue(1)->maxValue(100000)->suffix(__('mm'))
                ->helperText(__('Distance from the sensor down to the tank bottom. Used for readings received after saving.')),
            TextInput::make('sensor_offset_mm')->label(__('Gap above a full tank'))
                ->integer()->minValue(0)->maxValue(7500)->default(0)->suffix(__('mm'))
                ->dehydrateStateUsing(fn (string|int|null $state): int => (int) $state)
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    $height = $get('tank_height_mm');

                    if (is_numeric($height) && is_numeric($value) && (int) $value >= (int) $height) {
                        $fail(__('The gap must be smaller than the tank height.'));
                    }
                })
                ->helperText(__('Distance from the sensor down to the water when the tank is full. Mount the sensor at least 300 mm above it.')),
            Select::make('status')->label(__('Status'))
                ->options(SensorStatus::class)->default(SensorStatus::Active)->required()->selectablePlaceholder(false),
            Textarea::make('notes')->label(__('Notes'))->rows(3)->maxLength(2000)->columnSpanFull(),
        ];
    }
}
