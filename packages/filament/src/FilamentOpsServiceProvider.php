<?php

declare(strict_types=1);

namespace YusufSaif\FilamentOps;

use Illuminate\Support\ServiceProvider;

final class FilamentOpsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-ops');
    }
}
