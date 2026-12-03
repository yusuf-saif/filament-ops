<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use YusufSaif\LaravelOpsCore\Checks\SchedulerHeartbeatCheck;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

it('warns when scheduler heartbeat has never been recorded', function (): void {
    Cache::forget(SchedulerHeartbeatCheck::CACHE_KEY);

    $result = (new SchedulerHeartbeatCheck)->run();

    expect($result->status)->toBe(HealthStatus::Warning)
        ->and($result->checkId)->toBe('scheduler');
});

it('passes when scheduler heartbeat is fresh', function (): void {
    Cache::forever(SchedulerHeartbeatCheck::CACHE_KEY, time() - 30);

    $result = (new SchedulerHeartbeatCheck(180))->run();

    expect($result->status)->toBe(HealthStatus::Healthy);
});

it('warns when stale and fails when critically stale', function (): void {
    Cache::forever(SchedulerHeartbeatCheck::CACHE_KEY, time() - 200);
    expect((new SchedulerHeartbeatCheck(180))->run()->status)->toBe(HealthStatus::Warning);

    Cache::forever(SchedulerHeartbeatCheck::CACHE_KEY, time() - 400);
    expect((new SchedulerHeartbeatCheck(180))->run()->status)->toBe(HealthStatus::Failed);
});
