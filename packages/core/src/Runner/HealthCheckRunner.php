<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Runner;

use Throwable;
use YusufSaif\LaravelOpsCore\Contracts\HasTimeout;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;
use YusufSaif\LaravelOpsCore\Exceptions\CheckTimeoutException;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;
use YusufSaif\LaravelOpsCore\Support\MetadataRedactor;

final class HealthCheckRunner
{
    public function __construct(
        private readonly HealthCheckRegistry $registry,
        private readonly MetadataRedactor $redactor = new MetadataRedactor,
        private readonly int $defaultTimeoutSeconds = 5,
    ) {}

    /**
     * Run all registered checks, or a filtered subset by ID.
     *
     * @param  list<string>|null  $onlyIds
     * @return array<string, CheckResult>
     */
    public function runAll(?array $onlyIds = null): array
    {
        $checks = $onlyIds !== null
            ? $this->registry->only($onlyIds)
            : $this->registry->all();

        $results = [];

        foreach ($checks as $id => $check) {
            $results[$id] = $this->runOne($check);
        }

        return $results;
    }

    public function runOne(HealthCheck $check): CheckResult
    {
        $timeoutSeconds = $this->resolveTimeoutSeconds($check);
        $startedAt = hrtime(true);

        try {
            $result = $this->executeWithTimeout($check, $timeoutSeconds);
            $durationMs = (hrtime(true) - $startedAt) / 1_000_000;

            $status = $result->status;
            $summary = $result->summary;
            $metadata = $result->metadata;

            if ($timeoutSeconds !== null && $timeoutSeconds > 0 && $durationMs > ($timeoutSeconds * 1000)) {
                if ($status === HealthStatus::Healthy) {
                    $status = HealthStatus::Warning;
                    $summary = "{$summary} (exceeded {$timeoutSeconds}s timeout budget)";
                }

                $metadata['timed_out'] = true;
            }

            return new CheckResult(
                status: $status,
                summary: $summary,
                durationMs: $durationMs,
                metadata: $this->redactor->redact($metadata),
                checkedAt: $result->checkedAt ?? now()->toImmutable(),
                checkId: $result->checkId ?? $check->id(),
                guidance: $result->guidance,
            );
        } catch (CheckTimeoutException) {
            $durationMs = (hrtime(true) - $startedAt) / 1_000_000;

            return CheckResult::failed(
                summary: 'The health check timed out.',
                durationMs: $durationMs,
                metadata: $this->redactor->redact([
                    'timed_out' => true,
                    'exception' => CheckTimeoutException::class,
                ]),
                checkId: $check->id(),
            );
        } catch (Throwable $exception) {
            $durationMs = (hrtime(true) - $startedAt) / 1_000_000;

            // Do not expose exception messages, file paths, or traces in the default result.
            return CheckResult::failed(
                summary: 'The health check threw an exception.',
                durationMs: $durationMs,
                metadata: $this->redactor->redact([
                    'exception' => $exception::class,
                ]),
                checkId: $check->id(),
            );
        }
    }

    private function resolveTimeoutSeconds(HealthCheck $check): ?int
    {
        if ($check instanceof HasTimeout) {
            return $check->timeoutSeconds();
        }

        return $this->defaultTimeoutSeconds;
    }

    private function executeWithTimeout(HealthCheck $check, ?int $timeoutSeconds): CheckResult
    {
        if (
            $timeoutSeconds === null
            || $timeoutSeconds <= 0
            || PHP_SAPI !== 'cli'
            || ! function_exists('pcntl_alarm')
            || ! function_exists('pcntl_async_signals')
            || ! function_exists('pcntl_signal')
        ) {
            return $check->run();
        }

        $previousAsync = pcntl_async_signals(true);
        $previousHandler = pcntl_signal_get_handler(SIGALRM);

        pcntl_signal(SIGALRM, static function () use ($check, $timeoutSeconds): void {
            throw CheckTimeoutException::afterSeconds($check->id(), $timeoutSeconds);
        });

        pcntl_alarm($timeoutSeconds);

        try {
            return $check->run();
        } finally {
            pcntl_alarm(0);
            pcntl_signal(SIGALRM, $previousHandler);
            pcntl_async_signals($previousAsync);
        }
    }
}
