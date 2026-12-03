<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Contracts;

interface HasTimeout
{
    /**
     * Maximum execution budget in seconds, or null to use the configured default.
     */
    public function timeoutSeconds(): ?int;
}
