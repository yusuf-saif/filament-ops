<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Enums;

enum HealthStatus: string
{
    case Healthy = 'healthy';
    case Warning = 'warning';
    case Failed = 'failed';
    case Unknown = 'unknown';
}
