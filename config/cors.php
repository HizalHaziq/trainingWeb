<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | MIROS Training Portal is a server-rendered Blade, Livewire, and Filament
    | application with server-to-server payment webhooks. Cross-origin browser
    | API access is disabled by default unless MIROS IT explicitly approves
    | specific origins via CORS_ALLOWED_ORIGINS.
    |
    */

    'paths' => [],

    'allowed_methods' => ['GET', 'POST', 'HEAD', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', (string) env('APP_URL', '')))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'X-Requested-With', 'X-CSRF-TOKEN', 'Accept'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
