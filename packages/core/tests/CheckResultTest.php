<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

it('creates healthy, warning, failed, and unknown results with defaults', function (): void {
    $healthy = CheckResult::healthy('All good', 12.5, ['driver' => 'pgsql'], 'db.primary', 'No action needed');
    expect($healthy->status)->toBe(HealthStatus::Healthy)
        ->and($healthy->summary)->toBe('All good')
        ->and($healthy->durationMs)->toBe(12.5)
        ->and($healthy->metadata)->toBe(['driver' => 'pgsql'])
        ->and($healthy->checkId)->toBe('db.primary')
        ->and($healthy->guidance)->toBe('No action needed')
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

it('serializes to array and is immutable', function (): void {
    $reflection = new ReflectionClass(CheckResult::class);

    expect($reflection->isReadOnly())->toBeTrue()
        ->and($reflection->isFinal())->toBeTrue();

    $result = CheckResult::healthy('OK', 5.5, ['ok' => true], 'app.ok', 'Keep going');
    $array = $result->toArray();

    expect($array['check_id'])->toBe('app.ok')
        ->and($array['status'])->toBe('healthy')
        ->and($array['summary'])->toBe('OK')
        ->and($array['guidance'])->toBe('Keep going')
        ->and($array['duration_ms'])->toBe(5.5)
        ->and($array['metadata'])->toBe(['ok' => true])
        ->and($array['checked_at'])->toBeString();
});
