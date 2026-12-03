<?php

declare(strict_types=1);

namespace App\Filament\Resources\SensorReadings;

use App\Filament\Resources\SensorReadings\Pages\ListSensorReadings;
use App\Filament\Resources\SensorReadings\Pages\ViewSensorReading;
use App\Filament\Resources\SensorReadings\Schemas\ReadingInfolist;
use App\Filament\Resources\SensorReadings\Tables\ReadingsTable;
use App\Models\SensorReading;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SensorReadingResource extends Resource
{
    protected static ?string $model = SensorReading::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('reading');
    }

    public static function getPluralModelLabel(): string
    {
        return __('readings');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components(ReadingInfolist::components());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(ReadingsTable::columns())
            ->defaultSort('received_at', 'desc')
            ->filters([
                SelectFilter::make('sensor')->label(__('Sensor'))->relationship('sensor', 'name')->searchable()->preload(),
                SelectFilter::make('location')->label(__('Location'))
                    ->relationship('sensor.location', 'name')->searchable()->preload(),
                ReadingsTable::dateRangeFilter(),
            ])
            ->recordActions([ViewAction::make()]);
    }

    /**
     * @return Builder<SensorReading>
     */
    public static function getEloquentQuery(): Builder
    {
        return SensorReading::query()->with('sensor.location');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSensorReadings::route('/'),
            'view' => ViewSensorReading::route('/{record}'),
        ];
    }
}
