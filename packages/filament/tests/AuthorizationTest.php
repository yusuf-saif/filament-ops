<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use YusufSaif\FilamentOps\FilamentOpsPlugin;

it('denies all abilities by default when unauthenticated or unconfigured', function (): void {
    $plugin = FilamentOpsPlugin::make();

    expect($plugin->userCanViewOverview())->toBeFalse()
        ->and($plugin->userCanViewTechnicalDetails())->toBeFalse()
        ->and($plugin->userCanManageIncidents())->toBeFalse()
        ->and($plugin->userCanRunChecks())->toBeFalse();
});

it('evaluates Laravel Gate abilities and fluent closure overrides', function (): void {
    $user = new class extends User
    {
        public int $id = 1;
    };

    $this->actingAs($user);

    Gate::define('ops.view-overview', fn (): bool => true);
    Gate::define('ops.run-checks', fn (): bool => false);

    $plugin = FilamentOpsPlugin::make()
        ->canViewTechnicalDetails(fn (): bool => true)
        ->canManageIncidents(fn (): bool => true);

    expect($plugin->userCanViewOverview())->toBeTrue()
        ->and($plugin->userCanRunChecks())->toBeFalse()
        ->and($plugin->userCanViewTechnicalDetails())->toBeTrue()
        ->and($plugin->userCanManageIncidents())->toBeTrue();
});
