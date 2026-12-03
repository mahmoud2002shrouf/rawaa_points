<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="rawaaMapPicker({
            latitude: $wire.$entangle(@js($field->getSiblingStatePath('latitude'))),
            longitude: $wire.$entangle(@js($field->getSiblingStatePath('longitude'))),
            map: @js(config('rawaa.map')),
            messages: @js([
                'unsupported' => __('This browser cannot report its position.'),
                'denied' => __('Permission to read your position was refused. Allow it in the browser, or pick the spot on the map.'),
                'unavailable' => __('Your position could not be determined. Pick the spot on the map.'),
            ]),
        })"
        style="display: flex; flex-direction: column; gap: 0.5rem;"
    >
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
            <x-filament::button type="button" color="gray" icon="heroicon-o-map-pin" x-on:click="locate()" x-bind:disabled="locating">
                {{ __('Use my current location') }}
            </x-filament::button>
            <span style="font-size: 0.8rem; opacity: 0.7;">{{ __('Or click on the map; the pin can be dragged.') }}</span>
        </div>

        <p x-show="error" x-text="error" role="alert" style="font-size: 0.85rem; color: #ef4444;"></p>

        <div wire:ignore>
            <div x-ref="map" class="rawaa-map" dir="ltr" style="height: 20rem;"></div>
        </div>
    </div>
</x-dynamic-component>
