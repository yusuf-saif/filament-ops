<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Adapters\Pulse;

final class PulseLinkResolver
{
    public function isAvailable(): bool
    {
        if (! config('laravel-ops.integrations.pulse.enabled', true)) {
            return false;
        }

        return class_exists('Laravel\\Pulse\\Pulse');
    }

    public function resolveUrl(): ?string
    {
        if (! $this->isAvailable()) {
            return null;
        }

        $configured = config('laravel-ops.integrations.pulse.url');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $path = ltrim((string) config('pulse.path', 'pulse'), '/');

        return url($path);
    }
}
