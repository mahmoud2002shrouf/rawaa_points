<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locations\Widgets;

use App\Models\Sensor;
use App\Services\LocationMarkers;
use Filament\Widgets\Widget;

class LocationsMap extends Widget
{
    protected string $view = 'filament.widgets.locations-map';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'markers' => app(LocationMarkers::class)->all(),
            // Sensors that cannot appear on the map: no location, or a location without coordinates.
            'unplaced' => Sensor::query()
                ->whereDoesntHave('location', fn ($query) => $query->whereNotNull('latitude')->whereNotNull('longitude'))
                ->count(),
        ];
    }
}
