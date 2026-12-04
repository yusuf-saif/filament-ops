<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Adapters\SpatieHealth;

use Illuminate\Support\Str;
use Throwable;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;
use YusufSaif\LaravelOpsCore\Support\MetadataRedactor;

final class SpatieCheckBridge implements HealthCheck
{
    public function __construct(
        private readonly object $spatieCheck,
        private readonly MetadataRedactor $redactor = new MetadataRedactor,
    ) {}

    public function id(): string
    {
        $name = method_exists($this->spatieCheck, 'getName')
            ? (string) $this->spatieCheck->getName()
            : class_basename($this->spatieCheck);

        return 'spatie:'.Str::snake($name);
    }

    public function name(): string
    {
        if (method_exists($this->spatieCheck, 'getLabel')) {
            return (string) $this->spatieCheck->getLabel();
        }

        if (method_exists($this->spatieCheck, 'getName')) {
            return (string) $this->spatieCheck->getName();
        }

        return class_basename($this->spatieCheck);
    }

    public function category(): string
    {
        return 'spatie-health';
    }

    public function run(): CheckResult
    {
        try {
            $spatieResult = $this->spatieCheck->run();

            $rawStatus = $spatieResult->status ?? null;
            $statusValue = is_object($rawStatus) && property_exists($rawStatus, 'value')
                ? (string) $rawStatus->value
                : (string) $rawStatus;

            $status = match (strtolower($statusValue)) {
                'ok' => HealthStatus::Healthy,
                'warning' => HealthStatus::Warning,
                'failed', 'crashed' => HealthStatus::Failed,
                default => HealthStatus::Unknown,
            };

            $summary = (string) ($spatieResult->notificationMessage
                ?? $spatieResult->shortSummary
                ?? "Spatie check [{$this->name()}] completed with status [{$status->value}].");

            $meta = is_array($spatieResult->meta ?? null) ? $spatieResult->meta : [];

            return new CheckResult(
                status: $status,
                summary: $summary,
                metadata: $this->redactor->redact($meta),
                checkedAt: now()->toImmutable(),
                checkId: $this->id(),
            );
        } catch (Throwable $exception) {
            return CheckResult::failed(
                summary: "Spatie check [{$this->name()}] threw an exception.",
                metadata: ['exception' => $exception::class],
                checkId: $this->id(),
            );
        }
    }
}
