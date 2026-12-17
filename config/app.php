<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'de'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'de'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'de_DE'),

    'available_locales' => ['de', 'en'],

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | External URLs
    |--------------------------------------------------------------------------
    */

    'documentation_url' => env('DOCUMENTATION_URL', 'https://www.gisela-inventory.org/'),
    'source_code_url' => env('SOURCE_CODE_URL', 'https://github.com/schlagma/gisela'),
    'contributors_url' => env('CONTRIBUTORS_URL', 'https://github.com/schlagma/gisela/graphs/contributors'),
    'translate_url' => env('TRANSLATE_URL', 'https://translate.codeberg.org/projects/gisela/'),
    'lending_regulations_url' => env('LENDING_REGULATIONS_URL'),
    'project_base_url' => env('PROJECT_BASE_URL'),
    'receipt_base_url' => env('RECEIPT_BASE_URL'),

    /* Map */

    'map' => [
        'tiles' => env('MAP_TILES', 'https://tiles.openfreemap.org/styles/liberty'),
        'default_latitude' => env('MAP_DEFAULT_LATITUDE', '50.681370'),
        'default_longitude' => env('MAP_DEFAULT_LONGITUDE', '10.933180'),
        'nominatim' => [
            'search_url' => env('MAP_NOMINATIM_SEARCH_URL', 'https://nominatim.openstreetmap.org/search'),
            'attribution' => env('MAP_NOMINATIM_ATTRIBUTION', "Search powered by <a href='https://www.openstreetmap.org/copyright' target='_blank'>OpenStreetMap</a>."),
        ],
    ],

    'groups' => [
        'admin' => env('GROUP_ADMIN', 'admin'),
        'hv' => env('GROUP_HV', 'hv'),
        'ab' => env('GROUP_AB', 'ab'),
        'kv' => env('GROUP_KV', 'kv'),
    ],

    /* Email addresses notified about lending requests */

    'emails' => [
        'hv' => env('EMAIL_HV'),
        'kv' => env('EMAIL_KV'),
    ],

    /* Languages of the mails, the default one is used if the one of the recipient is unknown */

    'email_locales' => [
        'default' => env('EMAIL_LOCALE') ?: 'de',
        'hv' => env('EMAIL_HV_LOCALE'),
        'kv' => env('EMAIL_KV_LOCALE'),
    ],
];
