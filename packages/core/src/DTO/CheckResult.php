<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\DTO;

use DateTimeImmutable;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

final readonly class CheckResult
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public HealthStatus $status,
        public string $summary,
        public ?float $durationMs = 0.0,
        public array $metadata = [],
        public ?DateTimeImmutable $checkedAt = null,
        public ?string $checkId = null,
        public ?string $guidance = null,
    ) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function healthy(
        string $summary,
        ?float $durationMs = 0.0,
        array $metadata = [],
        ?string $checkId = null,
        ?string $guidance = null,
    ): self {
        return new self(
            status: HealthStatus::Healthy,
            summary: $summary,
            durationMs: $durationMs,
            metadata: $metadata,
            checkedAt: new DateTimeImmutable,
            checkId: $checkId,
            guidance: $guidance,
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function warning(
        string $summary,
        ?float $durationMs = 0.0,
        array $metadata = [],
        ?string $checkId = null,
        ?string $guidance = null,
    ): self {
        return new self(
            status: HealthStatus::Warning,
            summary: $summary,
            durationMs: $durationMs,
            metadata: $metadata,
            checkedAt: new DateTimeImmutable,
            checkId: $checkId,
            guidance: $guidance,
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function failed(
        string $summary,
        ?float $durationMs = 0.0,
        array $metadata = [],
        ?string $checkId = null,
        ?string $guidance = null,
    ): self {
        return new self(
            status: HealthStatus::Failed,
            summary: $summary,
            durationMs: $durationMs,
            metadata: $metadata,
            checkedAt: new DateTimeImmutable,
            checkId: $checkId,
            guidance: $guidance,
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function unknown(
        string $summary,
        ?float $durationMs = 0.0,
        array $metadata = [],
        ?string $checkId = null,
        ?string $guidance = null,
    ): self {
        return new self(
            status: HealthStatus::Unknown,
            summary: $summary,
            durationMs: $durationMs,
            metadata: $metadata,
            checkedAt: new DateTimeImmutable,
            checkId: $checkId,
            guidance: $guidance,
        );
    }

    /**
     * @return array{
     *     check_id: string|null,
     *     status: string,
     *     summary: string,
     *     guidance: string|null,
     *     duration_ms: float|null,
     *     metadata: array<string, mixed>,
     *     checked_at: string|null,
     * }
     */
    public function toArray(): array
    {
        return [
            'check_id' => $this->checkId,
            'status' => $this->status->value,
            'summary' => $this->summary,
            'guidance' => $this->guidance,
            'duration_ms' => $this->durationMs,
            'metadata' => $this->metadata,
            'checked_at' => $this->checkedAt?->format(DATE_ATOM),
        ];
    }
}
