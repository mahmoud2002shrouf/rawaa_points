<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sensors\Pages;

use App\Filament\Resources\Sensors\SensorResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSensor extends EditRecord
{
    protected static string $resource = SensorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription(__('All readings of this sensor are deleted permanently. If the device keeps transmitting, it is registered again as a new sensor.')),
        ];
    }
}
