<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Runner;

use Throwable;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;

final class HealthCheckRunner
{
    public function __construct(
        private readonly HealthCheckRegistry $registry,
    ) {}

    /**
     * Run all registered checks.
     *
     * Persistence, timeout isolation, scheduling, and incident creation will
     * be added in later implementation tasks. This first runner deliberately
     * returns results and does not write to the database.
     *
     * @return array<string, CheckResult>
     */
    public function runAll(): array
    {
        $results = [];

        foreach ($this->registry->all() as $id => $check) {
            $results[$id] = $this->runOne($check);
        }

        return $results;
    }

    private function runOne(HealthCheck $check): CheckResult
    {
        $startedAt = hrtime(true);

        try {
            $result = $check->run();
            $durationMs = (hrtime(true) - $startedAt) / 1_000_000;

            return new CheckResult(
                status: $result->status,
                message: $result->message,
                durationMs: $durationMs,
                metadata: $result->metadata,
                checkedAt: $result->checkedAt ?? now()->toImmutable(),
            );
        } catch (Throwable $exception) {
            $durationMs = (hrtime(true) - $startedAt) / 1_000_000;

            // Do not expose exception messages or traces in the default result.
            return CheckResult::failed(
                message: 'The health check threw an exception.',
                durationMs: $durationMs,
                metadata: [
                    'exception' => $exception::class,
                ],
            );
        }
    }
}
