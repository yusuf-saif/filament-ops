<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Incidents\IncidentManager;
use YusufSaif\LaravelOpsCore\LaravelOpsCoreServiceProvider;
use YusufSaif\LaravelOpsCore\Notifications\IncidentNotification;
use YusufSaif\LaravelOpsCore\Notifications\NotificationDispatcher;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->app->register(LaravelOpsCoreServiceProvider::class);
    $this->artisan('migrate');
    Notification::fake();
});

it('routes notifications by severity and enforces cooldown throttling', function (): void {
    config()->set('laravel-ops.notifications.routes.mail', 'ops@example.com');
    config()->set('laravel-ops.notifications.routes.slack', 'https://hooks.slack.test/123');
    config()->set('laravel-ops.notifications.cooldown_minutes', 60);

    $manager = $this->app->make(IncidentManager::class);
    $dispatcher = $this->app->make(NotificationDispatcher::class);

    $incident = $manager->recordCheckResult(CheckResult::warning('Slow DB', checkId: 'database'));

    Notification::assertSentOnDemand(IncidentNotification::class, function (IncidentNotification $notification): bool {
        return $notification->channels === ['database', 'mail']
            && $notification->trigger === 'detected';
    });

    // Within cooldown: non-bypassed dispatch should be throttled.
    $dispatcher->dispatch($incident->refresh(), 'occurrence_recorded', false);
    Notification::assertSentOnDemandTimes(IncidentNotification::class, 1);

    // Escalation bypasses cooldown and routes to critical channels.
    $manager->recordCheckResult(CheckResult::failed('DB Down', checkId: 'database'));
    Notification::assertSentOnDemandTimes(IncidentNotification::class, 2);
});

it('isolates notification transport failures', function (): void {
    config()->set('laravel-ops.notifications.routes.mail', 'ops@example.com');

    Notification::shouldReceive('send')
        ->once()
        ->andThrow(new RuntimeException('SMTP server unreachable'));

    $manager = $this->app->make(IncidentManager::class);
    $incident = $manager->recordCheckResult(CheckResult::failed('Broken', checkId: 'cache'));

    expect($incident)->not->toBeNull();
});
