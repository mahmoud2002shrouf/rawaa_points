<?php

declare(strict_types=1);

namespace App\Providers;

use Filament\Schemas\Schema;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dates are stored in UTC and shown in this timezone.
        FilamentTimezone::set(config()->string('rawaa.display_timezone'));

        // Leaflet is kept in the repository and served by the application; only map tiles come from outside.
        FilamentAsset::register([
            Css::make('leaflet', resource_path('vendor/leaflet/leaflet.css')),
            Css::make('map', resource_path('css/filament/rawaa-map.css')),
            Js::make('leaflet', resource_path('vendor/leaflet/leaflet.js')),
            Js::make('map', resource_path('js/filament/rawaa-map.js')),
        ], 'rawaa');

        // Digits stay Latin in both languages, matching the readings, charts and payloads.
        Table::configureUsing(fn (Table $table) => $table->defaultNumberLocale('en'));
        Schema::configureUsing(fn (Schema $schema) => $schema->defaultNumberLocale('en'));
    }
}
