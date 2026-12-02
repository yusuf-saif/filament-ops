<?php

declare(strict_types=1);

namespace YourVendor\LaravelOpsCore\Contracts;

use YourVendor\LaravelOpsCore\DTO\CheckResult;

interface HealthCheck
{
    /**
     * Stable machine-readable identifier, e.g. "database.primary".
     */
    public function id(): string;

    public function name(): string;

    /**
     * Grouping label such as "database", "queue", or "storage".
     */
    public function category(): string;

    /**
     * Execute the check and return a normalized result.
     */
    public function run(): CheckResult;
}
