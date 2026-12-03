<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use YusufSaif\FilamentOps\FilamentOpsPlugin;
use YusufSaif\FilamentOps\FilamentOpsServiceProvider;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Enums\IncidentStatus;
use YusufSaif\LaravelOpsCore\Incidents\IncidentManager;
use YusufSaif\LaravelOpsCore\LaravelOpsCoreServiceProvider;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->app->register(LaravelOpsCoreServiceProvider::class);
    $this->app->register(FilamentOpsServiceProvider::class);
    $this->artisan('migrate');
});

it('transitions incidents through acknowledge, resolve, and reopen via IncidentManager', function (): void {
    $plugin = FilamentOpsPlugin::make()->canManageIncidents(fn (): bool => true);
    expect($plugin->userCanManageIncidents())->toBeTrue();

    $manager = $this->app->make(IncidentManager::class);
    $incident = $manager->recordCheckResult(CheckResult::failed('Cache down', checkId: 'cache'));

    $ack = $manager->acknowledge($incident, 1, 'Investigating cache');
    expect($ack->status)->toBe(IncidentStatus::Acknowledged);

    $resolved = $manager->resolve($ack, 1, 'Restarted Redis');
    expect($resolved->status)->toBe(IncidentStatus::Resolved);

    $reopened = $manager->reopen($resolved, 1, 'Issue returned');
    expect($reopened->status)->toBe(IncidentStatus::Reopened)
        ->and($reopened->events()->pluck('type')->all())->toBe([
            'detected',
            'acknowledged',
            'resolved',
            'reopened',
        ]);
});
