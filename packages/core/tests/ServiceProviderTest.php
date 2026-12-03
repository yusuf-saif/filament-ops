<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\LaravelOpsCoreServiceProvider;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;

final class ConfiguredDummyCheck implements HealthCheck
{
    public function id(): string
    {
        return 'configured.dummy';
    }

    public function name(): string
    {
        return 'Configured Dummy';
    }

    public function category(): string
    {
        return 'test';
    }

    public function run(): CheckResult
    {
        return CheckResult::healthy('OK');
    }
}

it('merges default config and registers publishable config tag', function (): void {
    $this->app->register(LaravelOpsCoreServiceProvider::class);

    expect(config('laravel-ops.enabled'))->toBeTrue()
        ->and(config('laravel-ops.connection'))->toBeNull()
        ->and(config('laravel-ops.checks'))->toBeArray();

    $paths = ServiceProvider::pathsToPublish(LaravelOpsCoreServiceProvider::class, 'laravel-ops-config');
    expect($paths)->not->toBeEmpty();
});

it('auto-registers configured checks when enabled', function (): void {
    config()->set('laravel-ops.enabled', true);
    config()->set('laravel-ops.checks', [ConfiguredDummyCheck::class]);

    $provider = new LaravelOpsCoreServiceProvider($this->app);
    $provider->register();
    $provider->boot();

    $registry = $this->app->make(HealthCheckRegistry::class);

    expect($registry->find('configured.dummy'))->toBeInstanceOf(ConfiguredDummyCheck::class);
});
