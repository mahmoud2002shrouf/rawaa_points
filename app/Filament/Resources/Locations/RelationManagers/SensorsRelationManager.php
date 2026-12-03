<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locations\RelationManagers;

use App\Filament\Resources\Sensors\Schemas\SensorForm;
use App\Filament\Resources\Sensors\SensorResource;
use App\Filament\Resources\Sensors\Tables\SensorsTable;
use App\Models\Sensor;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SensorsRelationManager extends RelationManager
{
    protected static string $relationship = 'sensors';

    public function form(Schema $schema): Schema
    {
        // The location is the record being edited, so it is not asked for.
        return $schema->components(SensorForm::components(withLocation: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns(SensorsTable::columns(withLocation: false))
            ->defaultSort('name')
            ->headerActions([CreateAction::make()])
            ->recordActions([
                Action::make('open')
                    ->label(__('Open'))
                    ->icon(Heroicon::OutlinedArrowRight)
                    ->url(fn (Sensor $record): string => SensorResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
