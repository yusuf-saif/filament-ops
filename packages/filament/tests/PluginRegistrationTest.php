<?php

declare(strict_types=1);

use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use YusufSaif\FilamentOps\FilamentOpsPlugin;
use YusufSaif\FilamentOps\FilamentOpsServiceProvider;
use YusufSaif\FilamentOps\Pages\HealthChecksPage;
use YusufSaif\FilamentOps\Pages\SystemHealthPage;
use YusufSaif\FilamentOps\Resources\IncidentResource;
use YusufSaif\FilamentOps\Widgets\ActiveIncidentsWidget;
use YusufSaif\FilamentOps\Widgets\LatestCheckRunsWidget;
use YusufSaif\FilamentOps\Widgets\OpsHealthOverviewWidget;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Incidents\IncidentManager;
use YusufSaif\LaravelOpsCore\LaravelOpsCoreServiceProvider;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->app->register(LaravelOpsCoreServiceProvider::class);
    $this->app->register(FilamentOpsServiceProvider::class);
    $this->artisan('migrate');
});

it('registers pages, resources, widgets, and active incident badge on a panel', function (): void {
    $plugin = FilamentOpsPlugin::make()
        ->navigationGroup('Monitoring')
        ->navigationSort(50)
        ->registerWidgets(true);

    $panel = Panel::make()
        ->id('admin')
        ->path('admin')
        ->plugin($plugin);

    expect($plugin->getId())->toBe('filament-ops')
        ->and($plugin->getNavigationGroup())->toBe('Monitoring')
        ->and($plugin->getNavigationSort())->toBe(50)
        ->and($panel->getPages())->toContain(SystemHealthPage::class, HealthChecksPage::class)
        ->and($panel->getResources())->toContain(IncidentResource::class)
        ->and($panel->getWidgets())->toContain(
            OpsHealthOverviewWidget::class,
            LatestCheckRunsWidget::class,
            ActiveIncidentsWidget::class,
        );

    expect(IncidentResource::getNavigationBadge())->toBeNull();

    $this->app->make(IncidentManager::class)
        ->recordCheckResult(CheckResult::failed('Down', checkId: 'database'));

    expect(IncidentResource::getNavigationBadge())->toBe('1');
});
