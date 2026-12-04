<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore;

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use YusufSaif\LaravelOpsCore\Adapters\Horizon\HorizonWorkloadCheck;
use YusufSaif\LaravelOpsCore\Adapters\Pulse\PulseLinkResolver;
use YusufSaif\LaravelOpsCore\Adapters\SpatieHealth\SpatieHealthRegistrar;
use YusufSaif\LaravelOpsCore\Adapters\Telescope\TelescopeLinkResolver;
use YusufSaif\LaravelOpsCore\Collectors\ExceptionCollector;
use YusufSaif\LaravelOpsCore\Collectors\FailedJobCollector;
use YusufSaif\LaravelOpsCore\Console\PruneOpsHistoryCommand;
use YusufSaif\LaravelOpsCore\Console\RecordSchedulerHeartbeatCommand;
use YusufSaif\LaravelOpsCore\Console\RunHealthChecksCommand;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\Incidents\FingerprintGenerator;
use YusufSaif\LaravelOpsCore\Incidents\IncidentManager;
use YusufSaif\LaravelOpsCore\Notifications\NotificationDispatcher;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;
use YusufSaif\LaravelOpsCore\Repositories\CheckRunRepository;
use YusufSaif\LaravelOpsCore\Runner\HealthCheckRunner;
use YusufSaif\LaravelOpsCore\Support\MetadataRedactor;

final class LaravelOpsCoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/laravel-ops.php',
            'laravel-ops',
        );

        $this->app->singleton(MetadataRedactor::class);
        $this->app->singleton(HealthCheckRegistry::class);
        $this->app->singleton(HealthCheckRunner::class);
        $this->app->singleton(CheckRunRepository::class);
        $this->app->singleton(FingerprintGenerator::class);
        $this->app->singleton(NotificationDispatcher::class);
        $this->app->singleton(IncidentManager::class);
        $this->app->singleton(SpatieHealthRegistrar::class);
        $this->app->singleton(PulseLinkResolver::class);
        $this->app->singleton(TelescopeLinkResolver::class);
        $this->app->singleton(FailedJobCollector::class);
        $this->app->singleton(ExceptionCollector::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/laravel-ops.php' => config_path('laravel-ops.php'),
        ], 'laravel-ops-config');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                RunHealthChecksCommand::class,
                RecordSchedulerHeartbeatCommand::class,
                PruneOpsHistoryCommand::class,
            ]);
        }

        if (config('laravel-ops.enabled', true)) {
            $registry = $this->app->make(HealthCheckRegistry::class);

            foreach (config('laravel-ops.checks', []) as $check) {
                $instance = $check instanceof HealthCheck
                    ? $check
                    : $this->app->make($check);

                $registry->register($instance);
            }

            $this->app->make(SpatieHealthRegistrar::class)->register();

            if (
                config('laravel-ops.integrations.horizon.enabled', true)
                && class_exists('Laravel\\Horizon\\Horizon')
                && ! $registry->has('horizon')
            ) {
                $registry->register($this->app->make(HorizonWorkloadCheck::class));
            }

            Event::listen(JobFailed::class, [FailedJobCollector::class, 'handle']);
            Event::listen(MessageLogged::class, [ExceptionCollector::class, 'handle']);
        }
    }
}
