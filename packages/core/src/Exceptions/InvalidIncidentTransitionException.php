<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Exceptions;

use LogicException;
use YusufSaif\LaravelOpsCore\Enums\IncidentStatus;

final class InvalidIncidentTransitionException extends LogicException
{
    public static function cannotTransition(IncidentStatus $from, string $action): self
    {
        return new self("Cannot [{$action}] an incident in [{$from->value}] status.");
    }
}
