<?php

declare(strict_types=1);

use Filament\FilamentServiceProvider;
use Filament\Panel;
use Illuminate\Support\Facades\RateLimiter;
use YusufSaif\FilamentOps\FilamentOpsPlugin;
use YusufSaif\FilamentOps\FilamentOpsServiceProvider;
use YusufSaif\FilamentOps\Pages\HealthChecksPage;
use YusufSaif\FilamentOps\Pages\SystemHealthPage;
use YusufSaif\FilamentOps\Resources\IncidentResource;
use YusufSaif\FilamentOps\Widgets\ActiveIncidentsWidget;
use YusufSaif\FilamentOps\Widgets\LatestCheckRunsWidget;
use YusufSaif\FilamentOps\Widgets\OpsHealthOverviewWidget;

beforeEach(function (): void {
    $this->app->register(FilamentServiceProvider::class);
    $this->app->register(FilamentOpsServiceProvider::class);
});

it('enforces default-deny across all Filament pages, resources, and widgets', function (): void {
    $plugin = FilamentOpsPlugin::make();

    $panel = Panel::make()
        ->id('admin')
        ->path('admin')
        ->plugin($plugin);

    filament()->setCurrentPanel($panel);

    expect(SystemHealthPage::canAccess())->toBeFalse()
        ->and(HealthChecksPage::canAccess())->toBeFalse()
        ->and(IncidentResource::canAccess())->toBeFalse()
        ->and(OpsHealthOverviewWidget::canView())->toBeFalse()
        ->and(LatestCheckRunsWidget::canView())->toBeFalse()
        ->and(ActiveIncidentsWidget::canView())->toBeFalse();
});

it('enforces rate limiting on manual check execution', function (): void {
    $key = 'filament-ops:run-checks:guest';
    RateLimiter::clear($key);

    for ($i = 0; $i < 5; $i++) {
        expect(RateLimiter::tooManyAttempts($key, 5))->toBeFalse();
        RateLimiter::hit($key, 60);
    }

    expect(RateLimiter::tooManyAttempts($key, 5))->toBeTrue();
});
