<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

it('defines all four required statuses and severity weights', function (): void {
    expect(HealthStatus::Healthy->value)->toBe('healthy')
        ->and(HealthStatus::Warning->value)->toBe('warning')
        ->and(HealthStatus::Failed->value)->toBe('failed')
        ->and(HealthStatus::Unknown->value)->toBe('unknown')
        ->and(HealthStatus::Healthy->severity())->toBe(0)
        ->and(HealthStatus::Unknown->severity())->toBe(1)
        ->and(HealthStatus::Warning->severity())->toBe(2)
        ->and(HealthStatus::Failed->severity())->toBe(3);
});

it('identifies healthy and problem statuses', function (): void {
    expect(HealthStatus::Healthy->isHealthy())->toBeTrue()
        ->and(HealthStatus::Healthy->isProblem())->toBeFalse()
        ->and(HealthStatus::Warning->isHealthy())->toBeFalse()
        ->and(HealthStatus::Warning->isProblem())->toBeTrue()
        ->and(HealthStatus::Failed->isProblem())->toBeTrue()
        ->and(HealthStatus::Unknown->isProblem())->toBeFalse();
});

it('computes worstOf across statuses', function (): void {
    expect(HealthStatus::worstOf())->toBe(HealthStatus::Unknown)
        ->and(HealthStatus::worstOf(HealthStatus::Healthy, HealthStatus::Unknown))->toBe(HealthStatus::Unknown)
        ->and(HealthStatus::worstOf(HealthStatus::Healthy, HealthStatus::Warning))->toBe(HealthStatus::Warning)
        ->and(HealthStatus::worstOf(HealthStatus::Warning, HealthStatus::Failed, HealthStatus::Healthy))->toBe(HealthStatus::Failed);
});
