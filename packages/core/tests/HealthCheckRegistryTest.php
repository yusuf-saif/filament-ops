<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Exceptions\DuplicateHealthCheckException;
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

it('registers, looks up, and filters checks in insertion order', function (): void {
    $registry = new HealthCheckRegistry;
    $first = makeFakeCheck('db.primary', 'Primary DB');
    $second = makeFakeCheck('cache.redis', 'Redis');

    $registry->registerMany([$first, $second]);

    expect($registry->count())->toBe(2)
        ->and($registry->has('db.primary'))->toBeTrue()
        ->and($registry->has('missing'))->toBeFalse()
        ->and($registry->get('db.primary'))->toBe($first)
        ->and(array_keys($registry->all()))->toBe(['db.primary', 'cache.redis'])
        ->and(array_keys($registry->only(['cache.redis'])))->toBe(['cache.redis'])
        ->and($registry->find('missing'))->toBeNull();
});

it('rejects empty check IDs', function (): void {
    $registry = new HealthCheckRegistry;
    $registry->register(makeFakeCheck(''));
})->throws(InvalidArgumentException::class);

it('throws DuplicateHealthCheckException on duplicate ID and allows explicit replace', function (): void {
    $registry = new HealthCheckRegistry;
    $first = makeFakeCheck('db.primary', 'First');
    $second = makeFakeCheck('db.primary', 'Second');

    $registry->register($first);

    expect(fn () => $registry->register($second))
        ->toThrow(DuplicateHealthCheckException::class);

    $registry->replace($second);

    expect($registry->count())->toBe(1)
        ->and($registry->get('db.primary'))->toBe($second);
});
