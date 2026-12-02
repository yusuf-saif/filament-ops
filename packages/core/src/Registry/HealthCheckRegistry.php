<?php

declare(strict_types=1);

namespace YourVendor\LaravelOpsCore\Registry;

use InvalidArgumentException;
use YourVendor\LaravelOpsCore\Contracts\HealthCheck;

final class HealthCheckRegistry
{
    /** @var array<string, HealthCheck> */
    private array $checks = [];

    public function register(HealthCheck $check): void
    {
        $id = $check->id();

        if ($id === '') {
            throw new InvalidArgumentException('A health check must have a non-empty ID.');
        }

        $this->checks[$id] = $check;
    }

    /**
     * @param iterable<HealthCheck> $checks
     */
    public function registerMany(iterable $checks): void
    {
        foreach ($checks as $check) {
            $this->register($check);
        }
    }

    /** @return array<string, HealthCheck> */
    public function all(): array
    {
        return $this->checks;
    }

    public function find(string $id): ?HealthCheck
    {
        return $this->checks[$id] ?? null;
    }

    public function count(): int
    {
        return count($this->checks);
    }
}
