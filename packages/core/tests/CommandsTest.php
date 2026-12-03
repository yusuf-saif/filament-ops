<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use YusufSaif\LaravelOpsCore\Checks\DatabaseCheck;
use YusufSaif\LaravelOpsCore\Checks\SchedulerHeartbeatCheck;
use YusufSaif\LaravelOpsCore\LaravelOpsCoreServiceProvider;
use YusufSaif\LaravelOpsCore\Models\CheckRun;
use YusufSaif\LaravelOpsCore\Models\Signal;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->app->register(LaravelOpsCoreServiceProvider::class);
    $this->artisan('migrate');
});

it('runs ops:check and persists check runs', function (): void {
    $this->app->make(HealthCheckRegistry::class)->register(new DatabaseCheck);

    $this->artisan('ops:check')
        ->assertSuccessful();

    expect(CheckRun::query()->count())->toBe(1)
        ->and(CheckRun::query()->first()->check_id)->toBe('database');
});

it('records scheduler heartbeat via ops:heartbeat', function (): void {
    Cache::forget(SchedulerHeartbeatCheck::CACHE_KEY);

    $this->artisan('ops:heartbeat')
        ->assertSuccessful();

    expect(Cache::get(SchedulerHeartbeatCheck::CACHE_KEY))->toBeInt();
});

it('prunes old check runs and signals via ops:prune', function (): void {
    CheckRun::query()->create([
        'check_id' => 'old.check',
        'status' => 'healthy',
        'summary' => 'Old',
        'checked_at' => now()->subDays(20),
    ]);

    CheckRun::query()->create([
        'check_id' => 'new.check',
        'status' => 'healthy',
        'summary' => 'New',
        'checked_at' => now()->subDays(2),
    ]);

    Signal::query()->create([
        'source' => 'exception',
        'severity' => 'error',
        'fingerprint' => 'abc',
        'title' => 'Old',
        'summary' => 'Old',
        'occurred_at' => now()->subDays(40),
    ]);

    $this->artisan('ops:prune')
        ->assertSuccessful();

    expect(CheckRun::query()->count())->toBe(1)
        ->and(CheckRun::query()->first()->check_id)->toBe('new.check')
        ->and(Signal::query()->count())->toBe(0);
});
