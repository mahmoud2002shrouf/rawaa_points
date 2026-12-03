<?php

declare(strict_types=1);

return [
    // Timezone used by the admin panel. The database always holds UTC.
    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'UTC'),

    // Languages offered by the panel's switcher. APP_LOCALE is the one used until the visitor picks.
    'locales' => [
        'ar' => 'العربية',
        'en' => 'English',
    ],

    // A sensor whose last battery reading is below this voltage counts as low.
    'low_battery_volts' => (float) env('RAWAA_LOW_BATTERY_VOLTS', 3.2),

    // The voltages shown as 0% and 100%. Dragino advises replacing the cell below 2.7 V and runs it up to 3.6 V.
    'battery' => [
        'empty_volts' => (float) env('RAWAA_BATTERY_EMPTY_VOLTS', 2.7),
        'full_volts' => (float) env('RAWAA_BATTERY_FULL_VOLTS', 3.6),
    ],

    // A sensor heard from within this window counts as online.
    'online_within_hours' => (int) env('RAWAA_ONLINE_WITHIN_HOURS', 24),

    // Webhook call logs older than this are deleted by the daily prune.
    'webhook_log_retention_days' => (int) env('RAWAA_WEBHOOK_LOG_RETENTION_DAYS', 30),

    // Used once, to create the first admin on an empty database.
    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'map' => [
        // OpenStreetMap's public tiles are fine for a small panel; point this elsewhere for heavy use.
        'tiles' => env('RAWAA_MAP_TILES', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',

        // Shown while there is no location to centre on.
        'latitude' => (float) env('RAWAA_MAP_LATITUDE', 31.62),
        'longitude' => (float) env('RAWAA_MAP_LONGITUDE', 35.07),
        'zoom' => (int) env('RAWAA_MAP_ZOOM', 10),
    ],

    'dds75' => [
        // Dragino's wiki divides the raw temperature by 10, its TTN decoder by 100.
        'temperature_divisor' => (int) env('RAWAA_DDS75_TEMPERATURE_DIVISOR', 10),

        // Distances outside the sensor's range are stored as null.
        'min_distance_mm' => 280,
        'max_distance_mm' => 7500,

        // No echo right after a distance below this is read as a full tank rather than a fault.
        'near_full_mm' => (int) env('RAWAA_NEAR_FULL_MM', 400),
    ],
];
