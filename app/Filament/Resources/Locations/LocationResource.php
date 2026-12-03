<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locations;

use App\Filament\Resources\Locations\Pages\CreateLocation;
use App\Filament\Resources\Locations\Pages\EditLocation;
use App\Filament\Resources\Locations\Pages\ListLocations;
use App\Filament\Resources\Locations\RelationManagers\SensorsRelationManager;
use App\Filament\Resources\Locations\Schemas\LocationForm;
use App\Filament\Resources\Locations\Widgets\LocationsMap;
use App\Models\Location;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('location');
    }

    public static function getPluralModelLabel(): string
    {
        return __('locations');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(LocationForm::components());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable(),
                TextColumn::make('address')->label(__('Address'))->searchable()->placeholder('—'),
                TextColumn::make('sensors_count')->label(__('Sensors'))->counts('sensors')->sortable(),
                TextColumn::make('map')->label(__('Map'))
                    ->state(fn (Location $record): ?string => $record->googleMapsUrl() === null ? null : __('Open in Google Maps'))
                    ->url(fn (Location $record): ?string => $record->googleMapsUrl(), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('primary')
                    ->placeholder('—'),
            ])
            ->defaultSort('name')
            ->recordActions([EditAction::make()]);
    }

    public static function getWidgets(): array
    {
        return [LocationsMap::class];
    }

    public static function getRelations(): array
    {
        return [SensorsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocations::route('/'),
            'create' => CreateLocation::route('/create'),
            'edit' => EditLocation::route('/{record}/edit'),
        ];
    }
}
