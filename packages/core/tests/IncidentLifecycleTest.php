<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Enums\IncidentSeverity;
use YusufSaif\LaravelOpsCore\Enums\IncidentStatus;
use YusufSaif\LaravelOpsCore\Exceptions\InvalidIncidentTransitionException;
use YusufSaif\LaravelOpsCore\Incidents\IncidentManager;
use YusufSaif\LaravelOpsCore\LaravelOpsCoreServiceProvider;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->app->register(LaravelOpsCoreServiceProvider::class);
    $this->artisan('migrate');
    Notification::fake();
});

it('creates, deduplicates, escalates, and auto-resolves incidents on recovery', function (): void {
    $manager = $this->app->make(IncidentManager::class);

    $first = $manager->recordCheckResult(CheckResult::warning('High latency', checkId: 'database'), 'Database');
    expect($first->code)->toBe('INC-000001')
        ->and($first->status)->toBe(IncidentStatus::Open)
        ->and($first->severity)->toBe(IncidentSeverity::Warning)
        ->and($first->occurrence_count)->toBe(1);

    $second = $manager->recordCheckResult(CheckResult::failed('Connection refused', checkId: 'database'), 'Database');
    expect($second->id)->toBe($first->id)
        ->and($second->occurrence_count)->toBe(2)
        ->and($second->severity)->toBe(IncidentSeverity::Critical);

    $resolved = $manager->recordCheckResult(CheckResult::healthy('Recovered', checkId: 'database'), 'Database');
    expect($resolved->status)->toBe(IncidentStatus::Resolved)
        ->and($resolved->resolved_by)->toBe('system')
        ->and($resolved->events()->pluck('type')->all())->toBe([
            'detected',
            'occurrence_recorded',
            'escalated',
            'auto_resolved',
        ]);
});

it('supports acknowledge, resolve, reopen, and guards invalid transitions', function (): void {
    $manager = $this->app->make(IncidentManager::class);

    $incident = $manager->recordCheckResult(CheckResult::failed('Disk full', checkId: 'storage'));

    $ack = $manager->acknowledge($incident, 'user-1', 'Investigating');
    expect($ack->status)->toBe(IncidentStatus::Acknowledged)
        ->and($ack->acknowledged_by)->toBe('user-1');

    expect(fn () => $manager->acknowledge($ack, 'user-1'))
        ->toThrow(InvalidIncidentTransitionException::class);

    $resolved = $manager->resolve($ack, 'user-1', 'Freed space');
    expect($resolved->status)->toBe(IncidentStatus::Resolved);

    $reopened = $manager->reopen($resolved, 'user-2', 'Still failing');
    expect($reopened->status)->toBe(IncidentStatus::Reopened);
});

it('reopens a recently resolved incident within the reopen window', function (): void {
    config()->set('laravel-ops.incidents.reopen_window_minutes', 60);

    $manager = $this->app->make(IncidentManager::class);

    $first = $manager->recordCheckResult(CheckResult::failed('Down', checkId: 'cache'));
    $manager->resolve($first, 'user-1');

    $reopened = $manager->recordCheckResult(CheckResult::failed('Down again', checkId: 'cache'));

    expect($reopened->id)->toBe($first->id)
        ->and($reopened->status)->toBe(IncidentStatus::Reopened)
        ->and($reopened->occurrence_count)->toBe(2);
});
