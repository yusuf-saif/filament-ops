<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Exceptions;

use RuntimeException;

final class CheckTimeoutException extends RuntimeException
{
    public static function afterSeconds(string $checkId, int $seconds): self
    {
        return new self("Health check [{$checkId}] exceeded timeout of {$seconds}s.");
    }
}
