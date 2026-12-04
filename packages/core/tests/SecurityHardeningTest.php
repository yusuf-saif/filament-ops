<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Incidents\IncidentManager;
use YusufSaif\LaravelOpsCore\LaravelOpsCoreServiceProvider;
use YusufSaif\LaravelOpsCore\Models\CheckRun;
use YusufSaif\LaravelOpsCore\Models\Incident;
use YusufSaif\LaravelOpsCore\Notifications\IncidentNotification;
use YusufSaif\LaravelOpsCore\Registry\HealthCheckRegistry;
use YusufSaif\LaravelOpsCore\Repositories\CheckRunRepository;
use YusufSaif\LaravelOpsCore\Runner\HealthCheckRunner;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->app->register(LaravelOpsCoreServiceProvider::class);
    $this->artisan('migrate');
    Notification::fake();
});

it('never persists sensitive keys in check runs, incidents, or notifications', function (): void {
    $registry = $this->app->make(HealthCheckRegistry::class);

    $registry->register(new class implements HealthCheck
    {
        public function id(): string
        {
            return 'security.probe';
        }

        public function name(): string
        {
            return 'Security Probe';
        }

        public function category(): string
        {
            return 'security';
        }

        public function run(): CheckResult
        {
            return CheckResult::failed(
                summary: 'External API unreachable',
                metadata: [
                    'password' => 'db-pass-123',
                    'api_token' => 'tok_live_999',
                    'authorization' => 'Bearer xyz',
                    'dsn' => 'pgsql://user:pass@host/db',
                    'secret' => 'top-secret',
                    'endpoint' => 'https://api.example.com',
                ],
                checkId: 'security.probe',
            );
        }
    });

    $results = $this->app->make(HealthCheckRunner::class)->runAll();
    $this->app->make(CheckRunRepository::class)->storeMany($results);
    $this->app->make(IncidentManager::class)->recordCheckResult($results['security.probe']);

    $checkRun = CheckRun::query()->firstOrFail();
    $incident = Incident::query()->firstOrFail();

    foreach (['password', 'api_token', 'authorization', 'dsn', 'secret'] as $sensitiveKey) {
        expect($checkRun->metadata[$sensitiveKey])->toBe('[REDACTED]')
            ->and($incident->metadata[$sensitiveKey])->toBe('[REDACTED]');
    }

    expect($checkRun->metadata['endpoint'])->toBe('https://api.example.com');

    $notification = new IncidentNotification($incident, 'detected');
    $payload = json_encode($notification->toArray(new stdClass));

    expect($payload)->not->toContain('db-pass-123')
        ->and($payload)->not->toContain('tok_live_999')
        ->and($payload)->not->toContain('top-secret');
});
