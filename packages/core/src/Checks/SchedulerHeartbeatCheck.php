<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Checks;

use DateTimeImmutable;
use Illuminate\Support\Facades\Cache;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;

final class SchedulerHeartbeatCheck implements HealthCheck
{
    public const CACHE_KEY = 'laravel_ops:scheduler_heartbeat';

    public function __construct(
        private readonly int $maxAgeSeconds = 180,
    ) {}

    public function id(): string
    {
        return 'scheduler';
    }

    public function name(): string
    {
        return 'Scheduler Heartbeat';
    }

    public function category(): string
    {
        return 'scheduler';
    }

    public function run(): CheckResult
    {
        $timestamp = Cache::get(self::CACHE_KEY);

        if (! is_int($timestamp) && ! is_numeric($timestamp)) {
            return CheckResult::warning(
                summary: 'Scheduler heartbeat has never been recorded.',
                checkId: $this->id(),
                guidance: 'Schedule `php artisan ops:heartbeat` every minute in your Laravel scheduler and verify cron is running.',
            );
        }

        $lastRun = (new DateTimeImmutable)->setTimestamp((int) $timestamp);
        $ageSeconds = max(0, time() - (int) $timestamp);
        $metadata = [
            'last_heartbeat_at' => $lastRun->format(DATE_ATOM),
            'age_seconds' => $ageSeconds,
            'max_age_seconds' => $this->maxAgeSeconds,
        ];

        if ($ageSeconds > ($this->maxAgeSeconds * 2)) {
            return CheckResult::failed(
                summary: "Scheduler heartbeat is critically stale ({$ageSeconds}s ago).",
                metadata: $metadata,
                checkId: $this->id(),
                guidance: 'Check cron / `schedule:run` / `schedule:work` process immediately.',
            );
        }

        if ($ageSeconds > $this->maxAgeSeconds) {
            return CheckResult::warning(
                summary: "Scheduler heartbeat is stale ({$ageSeconds}s ago).",
                metadata: $metadata,
                checkId: $this->id(),
                guidance: 'Verify cron is running `php artisan schedule:run` every minute.',
            );
        }

        return CheckResult::healthy(
            summary: "Scheduler heartbeat is fresh ({$ageSeconds}s ago).",
            metadata: $metadata,
            checkId: $this->id(),
        );
    }
}
