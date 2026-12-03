<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;
use YusufSaif\LaravelOpsCore\Runner\HealthCheckRunner;

it('runs registered checks, populates checkedAt and checkId, and redacts metadata', function (): void {
    $registry = new HealthCheckRegistry;

    $registry->register(new class implements HealthCheck
    {
        public function id(): string
        {
            return 'app.null_timestamp';
        }

        public function name(): string
        {
            return 'Null Timestamp Check';
        }

        public function category(): string
        {
            return 'app';
        }

        public function run(): CheckResult
        {
            return new CheckResult(
                status: HealthStatus::Warning,
                summary: 'Degraded',
                metadata: [
                    'queue_depth' => 42,
                    'api_token' => 'secret-token',
                ],
                checkedAt: null,
            );
        }
    });

    $runner = new HealthCheckRunner($registry);
    $results = $runner->runAll();

    expect($results)->toHaveKey('app.null_timestamp');

    $result = $results['app.null_timestamp'];

    expect($result->status)->toBe(HealthStatus::Warning)
        ->and($result->summary)->toBe('Degraded')
        ->and($result->checkId)->toBe('app.null_timestamp')
        ->and($result->metadata)->toBe([
            'queue_depth' => 42,
            'api_token' => '[REDACTED]',
        ])
        ->and($result->durationMs)->toBeGreaterThanOrEqual(0.0)
        ->and($result->checkedAt)->toBeInstanceOf(DateTimeImmutable::class);
});

it('filters checks by ID when running', function (): void {
    $registry = new HealthCheckRegistry;

    $registry->register(new class implements HealthCheck
    {
        public function id(): string
        {
            return 'first';
        }

        public function name(): string
        {
            return 'First';
        }

        public function category(): string
        {
            return 'app';
        }

        public function run(): CheckResult
        {
            return CheckResult::healthy('First OK');
        }
    });

    $registry->register(new class implements HealthCheck
    {
        public function id(): string
        {
            return 'second';
        }

        public function name(): string
        {
            return 'Second';
        }

        public function category(): string
        {
            return 'app';
        }

        public function run(): CheckResult
        {
            return CheckResult::healthy('Second OK');
        }
    });

    $runner = new HealthCheckRunner($registry);
    $results = $runner->runAll(['second']);

    expect(array_keys($results))->toBe(['second']);
});

it('isolates exceptions and does not leak raw exception messages', function (): void {
    $registry = new HealthCheckRegistry;

    $registry->register(new class implements HealthCheck
    {
        public function id(): string
        {
            return 'db.broken';
        }

        public function name(): string
        {
            return 'Broken DB';
        }

        public function category(): string
        {
            return 'database';
        }

        public function run(): CheckResult
        {
            throw new RuntimeException('Sensitive DSN password=secret');
        }
    });

    $registry->register(new class implements HealthCheck
    {
        public function id(): string
        {
            return 'app.ok';
        }

        public function name(): string
        {
            return 'Healthy Check';
        }

        public function category(): string
        {
            return 'app';
        }

        public function run(): CheckResult
        {
            return CheckResult::healthy('Still ran');
        }
    });

    $runner = new HealthCheckRunner($registry);
    $results = $runner->runAll();

    expect($results['db.broken']->status)->toBe(HealthStatus::Failed)
        ->and($results['db.broken']->summary)->toBe('The health check threw an exception.')
        ->and($results['db.broken']->summary)->not->toContain('secret')
        ->and($results['db.broken']->metadata)->toBe(['exception' => RuntimeException::class])
        ->and($results['app.ok']->status)->toBe(HealthStatus::Healthy);
});
