<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Enums;

enum HealthStatus: string
{
    case Healthy = 'healthy';
    case Warning = 'warning';
    case Failed = 'failed';
    case Unknown = 'unknown';

    public function severity(): int
    {
        return match ($this) {
            self::Healthy => 0,
            self::Unknown => 1,
            self::Warning => 2,
            self::Failed => 3,
        };
    }

    public function isHealthy(): bool
    {
        return $this === self::Healthy;
    }

    public function isProblem(): bool
    {
        return $this === self::Warning || $this === self::Failed;
    }

    public static function worstOf(self ...$statuses): self
    {
        if ($statuses === []) {
            return self::Unknown;
        }

        $worst = $statuses[0];

        foreach ($statuses as $status) {
            if ($status->severity() > $worst->severity()) {
                $worst = $status;
            }
        }

        return $worst;
    }
}
