<x-filament-widgets::widget>
    <x-filament::section :heading="__('Map of locations')">
        <div wire:ignore x-data="rawaaLocationsMap({ markers: @js($markers), map: @js(config('rawaa.map')) })">
            <div x-ref="map" class="rawaa-map" dir="ltr" style="height: 28rem;"></div>
        </div>

        @if ($markers === [])
            <p style="margin-top: 0.75rem; font-size: 0.85rem; opacity: 0.7;">{{ __('No location has a position on the map yet.') }}</p>
        @endif

        @if ($unplaced > 0)
            <p style="margin-top: 0.75rem; font-size: 0.85rem; opacity: 0.7;">{{ __('Sensors not shown on the map (no positioned location): :count', ['count' => $unplaced]) }}</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
