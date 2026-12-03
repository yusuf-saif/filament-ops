<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Checks\DatabaseCheck;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

it('passes when database connection responds', function (): void {
    $result = (new DatabaseCheck)->run();

    expect($result->status)->toBe(HealthStatus::Healthy)
        ->and($result->checkId)->toBe('database')
        ->and($result->metadata)->toHaveKeys(['connection', 'latency_ms']);
});

it('fails when database connection is invalid', function (): void {
    $result = (new DatabaseCheck('non_existent_connection'))->run();

    expect($result->status)->toBe(HealthStatus::Failed)
        ->and($result->guidance)->not->toBeNull();
});
