<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Adapters\Telescope;

use YusufSaif\LaravelOpsCore\Models\Incident;

final class TelescopeLinkResolver
{
    public function isAvailable(): bool
    {
        if (! config('laravel-ops.integrations.telescope.enabled', true)) {
            return false;
        }

        return class_exists('Laravel\\Telescope\\Telescope');
    }

    public function resolveForIncident(Incident $incident): ?string
    {
        if (! $this->isAvailable()) {
            return null;
        }

        $basePath = trim((string) config('telescope.path', 'telescope'), '/');

        $screen = match ($incident->source) {
            'failed_job' => 'jobs',
            'exception' => 'exceptions',
            'check' => match ($incident->check_id) {
                'scheduler' => 'schedule',
                'queue', 'horizon' => 'jobs',
                default => 'exceptions',
            },
            default => 'logs',
        };

        return url("{$basePath}/{$screen}");
    }
}
