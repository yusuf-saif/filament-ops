<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;

function makeFakeCheck(string $id, string $name = 'Fake Check'): HealthCheck
{
    return new class($id, $name) implements HealthCheck
    {
        public function __construct(
            private readonly string $checkId,
            private readonly string $checkName,
        ) {}

        public function id(): string
        {
            return $this->checkId;
        }

        public function name(): string
        {
            return $this->checkName;
        }

        public function category(): string
        {
            return 'test';
        }

        public function run(): CheckResult
        {
            return CheckResult::healthy('OK');
        }
    };
}

it('registers and finds checks in insertion order', function (): void {
    $registry = new HealthCheckRegistry;
    $first = makeFakeCheck('db.primary', 'Primary DB');
    $second = makeFakeCheck('cache.redis', 'Redis');

    $registry->registerMany([$first, $second]);

    expect($registry->count())->toBe(2)
        ->and(array_keys($registry->all()))->toBe(['db.primary', 'cache.redis'])
        ->and($registry->find('db.primary'))->toBe($first)
        ->and($registry->find('missing'))->toBeNull();
});

it('rejects empty check IDs', function (): void {
    $registry = new HealthCheckRegistry;
    $registry->register(makeFakeCheck(''));
})->throws(InvalidArgumentException::class);

it('overwrites when registering a duplicate ID', function (): void {
    $registry = new HealthCheckRegistry;
    $first = makeFakeCheck('db.primary', 'First');
    $second = makeFakeCheck('db.primary', 'Second');

    $registry->register($first);
    $registry->register($second);

    expect($registry->count())->toBe(1)
        ->and($registry->find('db.primary'))->toBe($second);
});
