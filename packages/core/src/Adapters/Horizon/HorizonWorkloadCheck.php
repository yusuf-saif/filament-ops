<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Adapters\Horizon;

use Throwable;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;

final class HorizonWorkloadCheck implements HealthCheck
{
    public function id(): string
    {
        return 'horizon';
    }

    public function name(): string
    {
        return 'Laravel Horizon';
    }

    public function category(): string
    {
        return 'queue';
    }

    public function run(): CheckResult
    {
        $masterRepoClass = 'Laravel\\Horizon\\Contracts\\MasterSupervisorRepository';
        $workloadRepoClass = 'Laravel\\Horizon\\Contracts\\WorkloadRepository';

        if (! interface_exists($masterRepoClass) && ! app()->bound($masterRepoClass)) {
            return CheckResult::unknown(
                summary: 'Laravel Horizon is not installed.',
                checkId: $this->id(),
            );
        }

        try {
            $masters = app($masterRepoClass)->all();

            if ($masters === []) {
                return CheckResult::failed(
                    summary: 'No active Horizon master supervisors detected.',
                    metadata: ['supervisors_count' => 0],
                    checkId: $this->id(),
                    guidance: 'Ensure `php artisan horizon` is running under your process supervisor.',
                );
            }

            $allPaused = collect($masters)->every(
                fn (mixed $master): bool => (is_object($master) && ($master->status ?? null) === 'paused')
                    || (is_array($master) && ($master['status'] ?? null) === 'paused')
            );

            if ($allPaused) {
                return CheckResult::failed(
                    summary: 'All Horizon master supervisors are paused.',
                    metadata: ['supervisors_count' => count($masters)],
                    checkId: $this->id(),
                    guidance: 'Run `php artisan horizon:continue` to resume queue processing.',
                );
            }

            $maxWaitSeconds = (int) config('laravel-ops.integrations.horizon.max_wait_seconds', 60);
            $queues = app()->bound($workloadRepoClass) || interface_exists($workloadRepoClass)
                ? app($workloadRepoClass)->get()
                : [];

            $highestWait = 0;

            foreach ($queues as $queue) {
                $wait = (int) (is_array($queue) ? ($queue['wait'] ?? 0) : ($queue->wait ?? 0));
                if ($wait > $highestWait) {
                    $highestWait = $wait;
                }
            }

            $metadata = [
                'supervisors_count' => count($masters),
                'queues' => count($queues),
                'max_wait_seconds' => $highestWait,
            ];

            if ($highestWait > $maxWaitSeconds) {
                return CheckResult::warning(
                    summary: "Horizon queue wait time ({$highestWait}s) exceeds threshold ({$maxWaitSeconds}s).",
                    metadata: $metadata,
                    checkId: $this->id(),
                    guidance: 'Consider scaling Horizon worker processes.',
                );
            }

            return CheckResult::healthy(
                summary: 'Horizon supervisors are active and queue wait times are normal.',
                metadata: $metadata,
                checkId: $this->id(),
            );
        } catch (Throwable $exception) {
            return CheckResult::failed(
                summary: 'Unable to inspect Laravel Horizon workload.',
                metadata: ['exception' => $exception::class],
                checkId: $this->id(),
            );
        }
    }
}
