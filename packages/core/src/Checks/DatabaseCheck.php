<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Checks;

use Illuminate\Support\Facades\DB;
use Throwable;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;

final class DatabaseCheck implements HealthCheck
{
    public function __construct(
        private readonly ?string $connection = null,
    ) {}

    public function id(): string
    {
        return 'database';
    }

    public function name(): string
    {
        return 'Database Connectivity';
    }

    public function category(): string
    {
        return 'database';
    }

    public function run(): CheckResult
    {
        $connectionName = $this->connection ?? config('database.default');
        $startedAt = hrtime(true);

        try {
            DB::connection($connectionName)->select('SELECT 1');
            $latencyMs = round((hrtime(true) - $startedAt) / 1_000_000, 2);

            return CheckResult::healthy(
                summary: "Database connection [{$connectionName}] responded.",
                metadata: [
                    'connection' => $connectionName,
                    'latency_ms' => $latencyMs,
                ],
                checkId: $this->id(),
            );
        } catch (Throwable $exception) {
            return CheckResult::failed(
                summary: "Database connection [{$connectionName}] failed.",
                metadata: [
                    'connection' => $connectionName,
                    'exception' => $exception::class,
                ],
                checkId: $this->id(),
                guidance: 'Verify database host, credentials, and network connectivity.',
            );
        }
    }
}
