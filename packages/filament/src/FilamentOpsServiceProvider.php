<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps;

use Illuminate\Support\ServiceProvider;

final class FilamentOpsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register Filament-specific services here.
    }

    public function boot(): void
    {
        // The Filament plugin is registered per panel by the application.
    }
}
