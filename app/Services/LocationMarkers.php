<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DistanceStatus;
use App\Enums\SignalQuality;
use App\Filament\Resources\Locations\LocationResource;
use App\Filament\Resources\Sensors\SensorResource;
use App\Filament\Support\Display;
use App\Models\Location;
use App\Models\Sensor;

/** What the overview map shows: one pin per placed location, listing its sensors. */
class LocationMarkers
{
    /**
     * @return list<array{name: string, url: string, latitude: float, longitude: float, state: string, sensors: list<array{name: string, url: string, details: string, ok: bool}>}>
     */
    public function all(): array
    {
        $locations = Location::query()
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->with(['sensors' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')
            ->get();

        $markers = [];

        foreach ($locations as $location) {
            $sensors = [];

            foreach ($location->sensors as $sensor) {
                $sensors[] = $this->sensor($sensor);
            }

            $markers[] = [
                'name' => $location->name,
                'url' => LocationResource::getUrl('edit', ['record' => $location]),
                'latitude' => (float) $location->latitude,
                'longitude' => (float) $location->longitude,
                // empty: no sensors here; alert: one is offline, low on battery or measuring badly.
                'state' => match (true) {
                    $sensors === [] => 'empty',
                    in_array(false, array_column($sensors, 'ok'), true) => 'alert',
                    default => 'ok',
                },
                'sensors' => $sensors,
            ];
        }

        return $markers;
    }

    /**
     * @return array{name: string, url: string, details: string, ok: bool}
     */
    private function sensor(Sensor $sensor): array
    {
        $online = $sensor->isOnline();
        $volts = $sensor->last_battery_v;
        $low = $volts !== null && (float) $volts < config()->float('rawaa.low_battery_volts');

        $details = [$online ? __('Online') : __('Offline')];

        if ($sensor->last_distance_mm !== null) {
            $details[] = number_format($sensor->last_distance_mm).' '.__('mm');
        }

        $measurement = $sensor->last_distance_status;

        if ($measurement !== null && $measurement !== DistanceStatus::Valid) {
            $details[] = $measurement->getLabel();
        }

        if ($volts !== null) {
            $details[] = __('Battery').' '.Display::batteryPercent($volts);
        }

        $signal = SignalQuality::fromLink($sensor->last_rssi, $sensor->last_snr);

        if ($signal !== null) {
            $details[] = __('Signal').': '.$signal->getLabel();
        }

        return [
            'name' => $sensor->name,
            'url' => SensorResource::getUrl('edit', ['record' => $sensor]),
            'details' => implode(' · ', $details),
            'ok' => $online && ! $low && ! ($measurement?->isFault() ?? false),
        ];
    }
}
