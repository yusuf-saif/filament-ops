<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Exceptions;

use LogicException;

final class DuplicateHealthCheckException extends LogicException
{
    public static function forId(string $id): self
    {
        return new self("A health check with ID [{$id}] is already registered. Use replace() to override it.");
    }
}
