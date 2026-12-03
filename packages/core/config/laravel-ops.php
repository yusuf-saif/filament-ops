<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Monitoring
    |--------------------------------------------------------------------------
    |
    | Keep checks lightweight. Individual checks should have their own
    | timeout and should never block the application's normal request path.
    |
    */
    'enabled' => env('LARAVEL_OPS_ENABLED', true),

    'connection' => env('LARAVEL_OPS_DB_CONNECTION', null),

    'default_timeout_seconds' => env('LARAVEL_OPS_CHECK_TIMEOUT', 5),

    'checks' => [
        // Register built-in and application-specific checks here.
    ],

    'history' => [
        'retention_days' => 30,
    ],

    'incidents' => [
        'enabled' => true,
        'deduplicate' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Central reporting (reserved for a future release)
    |--------------------------------------------------------------------------
    */
    'central' => [
        'enabled' => false,
        'endpoint' => env('LARAVEL_OPS_CENTRAL_ENDPOINT'),
        'token' => env('LARAVEL_OPS_CENTRAL_TOKEN'),
    ],
];
