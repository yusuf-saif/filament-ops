<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

it('creates healthy, warning, failed, and unknown results with defaults', function (): void {
    $healthy = CheckResult::healthy('All good', 12.5, ['driver' => 'pgsql']);
    expect($healthy->status)->toBe(HealthStatus::Healthy)
        ->and($healthy->message)->toBe('All good')
        ->and($healthy->durationMs)->toBe(12.5)
        ->and($healthy->metadata)->toBe(['driver' => 'pgsql'])
        ->and($healthy->checkedAt)->toBeInstanceOf(DateTimeImmutable::class);

    $warning = CheckResult::warning('High latency');
    expect($warning->status)->toBe(HealthStatus::Warning)
        ->and($warning->durationMs)->toBe(0.0)
        ->and($warning->metadata)->toBe([]);

    $failed = CheckResult::failed('Connection refused');
    expect($failed->status)->toBe(HealthStatus::Failed);

    $unknown = CheckResult::unknown('Not yet run');
    expect($unknown->status)->toBe(HealthStatus::Unknown);
});

it('is immutable', function (): void {
    $reflection = new ReflectionClass(CheckResult::class);

    expect($reflection->isReadOnly())->toBeTrue()
        ->and($reflection->isFinal())->toBeTrue();
});
