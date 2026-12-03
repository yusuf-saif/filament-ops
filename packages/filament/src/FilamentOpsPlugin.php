98<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps;

use Filament\Contracts\Plugin;
use Filament\Panel;

final class FilamentOpsPlugin implements Plugin
{
    public static function make(): static
    {
        return app(self::class);
    }

    public function getId(): string
    {
        return 'filament-ops';
    }

    public function register(Panel $panel): void
    {
        // Register dashboard pages, widgets, resources, and assets here.
        // Keep monitoring logic in the Core package.
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
