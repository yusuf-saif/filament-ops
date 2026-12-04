<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Adapters\SpatieHealth;

use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;
use YusufSaif\LaravelOpsCore\Support\MetadataRedactor;

final class SpatieHealthRegistrar
{
    public function __construct(
        private readonly HealthCheckRegistry $registry,
        private readonly MetadataRedactor $redactor = new MetadataRedactor,
    ) {}

    public function register(): void
    {
        if (! config('laravel-ops.integrations.spatie_health.enabled', true)) {
            return;
        }

        $facade = 'Spatie\\Health\\Facades\\Health';

        if (! class_exists($facade)) {
            return;
        }

        $checks = $facade::registeredChecks();

        foreach ($checks as $check) {
            $bridge = new SpatieCheckBridge($check, $this->redactor);

            if (! $this->registry->has($bridge->id())) {
                $this->registry->register($bridge);
            }
        }
    }
}
