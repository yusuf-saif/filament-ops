<?php

declare(strict_types=1);

namespace YourVendor\LaravelOpsCore\DTO;

use DateTimeImmutable;
use YourVendor\LaravelOpsCore\Enums\HealthStatus;

final readonly class CheckResult
{
    /**
     * @param array<string, scalar|null> $metadata
     */
    public function __construct(
        public HealthStatus $status,
        public string $message,
        public float $durationMs = 0,
        public array $metadata = [],
        public ?DateTimeImmutable $checkedAt = null,
    ) {
    }

    /**
     * @param array<string, scalar|null> $metadata
     */
    public static function healthy(
        string $message,
        float $durationMs = 0,
        array $metadata = [],
    ): self {
        return new self(
            status: HealthStatus::Healthy,
            message: $message,
            durationMs: $durationMs,
            metadata: $metadata,
            checkedAt: new DateTimeImmutable(),
        );
    }

    /**
     * @param array<string, scalar|null> $metadata
     */
    public static function warning(
        string $message,
        float $durationMs = 0,
        array $metadata = [],
    ): self {
        return new self(
            status: HealthStatus::Warning,
            message: $message,
            durationMs: $durationMs,
            metadata: $metadata,
            checkedAt: new DateTimeImmutable(),
        );
    }

    /**
     * @param array<string, scalar|null> $metadata
     */
    public static function failed(
        string $message,
        float $durationMs = 0,
        array $metadata = [],
    ): self {
        return new self(
            status: HealthStatus::Failed,
            message: $message,
            durationMs: $durationMs,
            metadata: $metadata,
            checkedAt: new DateTimeImmutable(),
        );
    }

    public static function unknown(string $message): self
    {
        return new self(
            status: HealthStatus::Unknown,
            message: $message,
            checkedAt: new DateTimeImmutable(),
        );
    }
}
