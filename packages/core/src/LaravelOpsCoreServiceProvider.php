<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore;

use Illuminate\Support\ServiceProvider;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;
use YusufSaif\LaravelOpsCore\Runner\HealthCheckRunner;

final class LaravelOpsCoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/laravel-ops.php',
            'laravel-ops',
        );

        $this->app->singleton(HealthCheckRegistry::class);
        $this->app->singleton(HealthCheckRunner::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/laravel-ops.php' => config_path('laravel-ops.php'),
        ], 'laravel-ops-config');

        if (config('laravel-ops.enabled', true)) {
            $registry = $this->app->make(HealthCheckRegistry::class);

            foreach (config('laravel-ops.checks', []) as $checkClass) {
                $registry->register($this->app->make($checkClass));
            }
        }
    }
}
