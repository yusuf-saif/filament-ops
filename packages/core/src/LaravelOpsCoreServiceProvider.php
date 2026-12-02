<?php

declare(strict_types=1);

namespace YourVendor\LaravelOpsCore;

use Illuminate\Support\ServiceProvider;
use YourVendor\LaravelOpsCore\Registry\HealthCheckRegistry;
use YourVendor\LaravelOpsCore\Runner\HealthCheckRunner;

final class LaravelOpsCoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/laravel-ops.php',
            'laravel-ops',
        );

        $this->app->singleton(HealthCheckRegistry::class);
        $this->app->singleton(HealthCheckRunner::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/laravel-ops.php' => config_path('laravel-ops.php'),
        ], 'laravel-ops-config');
    }
}
