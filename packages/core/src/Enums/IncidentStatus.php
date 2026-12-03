<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Enums;

enum IncidentStatus: string
{
    case Open = 'open';
    case Acknowledged = 'acknowledged';
    case Resolved = 'resolved';
    case Reopened = 'reopened';

    public function isActive(): bool
    {
        return $this !== self::Resolved;
    }
}
