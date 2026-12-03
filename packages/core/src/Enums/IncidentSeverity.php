<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Enums;

enum IncidentSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';

    public function weight(): int
    {
        return match ($this) {
            self::Info => 1,
            self::Warning => 2,
            self::Critical => 3,
        };
    }

    public static function fromHealthStatus(HealthStatus $status): self
    {
        return match ($status) {
            HealthStatus::Failed => self::Critical,
            HealthStatus::Warning => self::Warning,
            default => self::Info,
        };
    }
}
