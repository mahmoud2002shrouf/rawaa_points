<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sensors\RelationManagers;

use App\Filament\Resources\SensorReadings\Schemas\ReadingInfolist;
use App\Filament\Resources\SensorReadings\Tables\ReadingsTable;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ReadingsRelationManager extends RelationManager
{
    protected static string $relationship = 'readings';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Readings');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components(ReadingInfolist::components());
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('reading'))
            ->pluralModelLabel(__('readings'))
            ->columns(ReadingsTable::columns(withSensor: false))
            ->defaultSort('received_at', 'desc')
            ->filters([ReadingsTable::dateRangeFilter()])
            ->recordActions([ViewAction::make()]);
    }
}
