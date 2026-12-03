<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Checks;

use Illuminate\Support\Facades\Queue;
use Throwable;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;

final class QueueBacklogCheck implements HealthCheck
{
    public function __construct(
        private readonly ?string $connection = null,
        private readonly string $queue = 'default',
        private readonly int $warningThreshold = 100,
        private readonly int $failedThreshold = 500,
    ) {}

    public function id(): string
    {
        return 'queue';
    }

    public function name(): string
    {
        return 'Queue Backlog';
    }

    public function category(): string
    {
        return 'queue';
    }

    public function run(): CheckResult
    {
        $connectionName = $this->connection ?? config('queue.default');
        $driver = config("queue.connections.{$connectionName}.driver");

        if (in_array($driver, ['sync', 'null'], true)) {
            return CheckResult::unknown(
                summary: "Queue driver [{$driver}] does not support backlog inspection.",
                metadata: [
                    'connection' => $connectionName,
                    'driver' => $driver,
                    'queue' => $this->queue,
                ],
                checkId: $this->id(),
                guidance: 'Configure an asynchronous queue driver (e.g. redis or database) to monitor backlog.',
            );
        }

        try {
            $size = Queue::connection($connectionName)->size($this->queue);
            $metadata = [
                'connection' => $connectionName,
                'queue' => $this->queue,
                'size' => $size,
            ];

            if ($size >= $this->failedThreshold) {
                return CheckResult::failed(
                    summary: "Queue [{$this->queue}] backlog is critical ({$size} jobs).",
                    metadata: $metadata,
                    checkId: $this->id(),
                    guidance: 'Scale queue workers or inspect stuck/failing jobs.',
                );
            }

            if ($size >= $this->warningThreshold) {
                return CheckResult::warning(
                    summary: "Queue [{$this->queue}] backlog is elevated ({$size} jobs).",
                    metadata: $metadata,
                    checkId: $this->id(),
                    guidance: 'Monitor worker throughput and consider adding workers.',
                );
            }

            return CheckResult::healthy(
                summary: "Queue [{$this->queue}] backlog is normal ({$size} jobs).",
                metadata: $metadata,
                checkId: $this->id(),
            );
        } catch (Throwable $exception) {
            return CheckResult::unknown(
                summary: "Unable to inspect queue [{$this->queue}] on connection [{$connectionName}].",
                metadata: [
                    'connection' => $connectionName,
                    'queue' => $this->queue,
                    'exception' => $exception::class,
                ],
                checkId: $this->id(),
                guidance: 'Verify queue connection health and driver support for size inspection.',
            );
        }
    }
}
