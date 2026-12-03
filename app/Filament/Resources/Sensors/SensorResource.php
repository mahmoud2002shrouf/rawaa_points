<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sensors;

use App\Enums\SensorStatus;
use App\Filament\Resources\Sensors\Pages\CreateSensor;
use App\Filament\Resources\Sensors\Pages\EditSensor;
use App\Filament\Resources\Sensors\Pages\ListSensors;
use App\Filament\Resources\Sensors\RelationManagers\ReadingsRelationManager;
use App\Filament\Resources\Sensors\Schemas\SensorForm;
use App\Filament\Resources\Sensors\Tables\SensorsTable;
use App\Models\Sensor;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SensorResource extends Resource
{
    protected static ?string $model = Sensor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('sensor');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sensors');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(SensorForm::components());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(SensorsTable::columns())
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('location')->label(__('Location'))->relationship('location', 'name')->searchable()->preload(),
                SelectFilter::make('status')->label(__('Status'))->options(SensorStatus::class),
                TernaryFilter::make('online')->label(__('Connection'))
                    ->trueLabel(__('Online'))->falseLabel(__('Offline'))
                    ->queries(
                        // The condition lives in the model scope; offline is everything outside it.
                        true: fn (Builder $query): Builder => $query->whereIn('sensors.id', Sensor::query()->online()->select('id')),
                        false: fn (Builder $query): Builder => $query->whereNotIn('sensors.id', Sensor::query()->online()->select('id')),
                    ),
                Filter::make('low_battery')->label(__('Low battery'))->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereIn('sensors.id', Sensor::query()->lowBattery()->select('id'))),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ReadingsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSensors::route('/'),
            'create' => CreateSensor::route('/create'),
            'edit' => EditSensor::route('/{record}/edit'),
        ];
    }
}
