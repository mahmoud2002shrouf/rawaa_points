<?php

declare(strict_types=1);

namespace App\Filament\Resources\SensorReadings\Pages;

use App\Filament\Resources\SensorReadings\SensorReadingResource;
use Filament\Resources\Pages\ViewRecord;

class ViewSensorReading extends ViewRecord
{
    protected static string $resource = SensorReadingResource::class;
}
