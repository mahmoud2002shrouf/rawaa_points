<?php

declare(strict_types=1);

namespace App\Providers;

use Filament\Support\Facades\FilamentTimezone;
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
    }
}
