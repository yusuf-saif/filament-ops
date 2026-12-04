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

    'collectors' => [
        'failed_jobs' => env('LARAVEL_OPS_COLLECT_FAILED_JOBS', true),
        'exceptions' => env('LARAVEL_OPS_COLLECT_EXCEPTIONS', true),
    ],

    'retention' => [
        'check_runs_days' => env('LARAVEL_OPS_CHECK_RUNS_RETENTION_DAYS', 14),
        'signals_days' => env('LARAVEL_OPS_SIGNALS_RETENTION_DAYS', 30),
        'incidents_days' => env('LARAVEL_OPS_INCIDENTS_RETENTION_DAYS', 90),
    ],

    'incidents' => [
        'enabled' => true,
        'deduplicate' => true,
        'reopen_window_minutes' => env('LARAVEL_OPS_REOPEN_WINDOW_MINUTES', 60),
        'auto_resolve_on_recovery' => env('LARAVEL_OPS_AUTO_RESOLVE', true),
    ],

    'notifications' => [
        'enabled' => env('LARAVEL_OPS_NOTIFICATIONS_ENABLED', true),
        'cooldown_minutes' => env('LARAVEL_OPS_NOTIFICATION_COOLDOWN', 60),
        'notify_on_recovery' => env('LARAVEL_OPS_NOTIFY_ON_RECOVERY', true),
        'channels' => [
            'info' => ['database'],
            'warning' => ['database', 'mail'],
            'critical' => ['database', 'mail', 'slack'],
        ],
        'routes' => [
            'mail' => env('LARAVEL_OPS_MAIL_TO'),
            'slack' => env('LARAVEL_OPS_SLACK_WEBHOOK'),
        ],
        'notifiable_resolver' => null,
    ],

    'integrations' => [
        'spatie_health' => [
            'enabled' => env('LARAVEL_OPS_SPATIE_HEALTH_ENABLED', true),
        ],
        'horizon' => [
            'enabled' => env('LARAVEL_OPS_HORIZON_ENABLED', true),
            'max_wait_seconds' => env('LARAVEL_OPS_HORIZON_MAX_WAIT', 60),
        ],
        'pulse' => [
            'enabled' => env('LARAVEL_OPS_PULSE_ENABLED', true),
            'url' => env('LARAVEL_OPS_PULSE_URL'),
        ],
        'telescope' => [
            'enabled' => env('LARAVEL_OPS_TELESCOPE_ENABLED', true),
        ],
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
