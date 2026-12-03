<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Registry;

use InvalidArgumentException;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\Exceptions\DuplicateHealthCheckException;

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

        if (isset($this->checks[$id])) {
            throw DuplicateHealthCheckException::forId($id);
        }

        $this->checks[$id] = $check;
    }

    public function replace(HealthCheck $check): void
    {
        $id = $check->id();

        if ($id === '') {
            throw new InvalidArgumentException('A health check must have a non-empty ID.');
        }

        $this->checks[$id] = $check;
    }

    /**
     * @param  iterable<HealthCheck>  $checks
     */
    public function registerMany(iterable $checks): void
    {
        foreach ($checks as $check) {
            $this->register($check);
        }
    }

    public function has(string $id): bool
    {
        return isset($this->checks[$id]);
    }

    public function get(string $id): HealthCheck
    {
        if (! isset($this->checks[$id])) {
            throw new InvalidArgumentException("Health check [{$id}] is not registered.");
        }

        return $this->checks[$id];
    }

    public function find(string $id): ?HealthCheck
    {
        return $this->checks[$id] ?? null;
    }

    /** @return array<string, HealthCheck> */
    public function all(): array
    {
        return $this->checks;
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, HealthCheck>
     */
    public function only(array $ids): array
    {
        $filtered = [];

        foreach ($ids as $id) {
            if (isset($this->checks[$id])) {
                $filtered[$id] = $this->checks[$id];
            }
        }

        return $filtered;
    }

    public function count(): int
    {
        return count($this->checks);
    }
}
