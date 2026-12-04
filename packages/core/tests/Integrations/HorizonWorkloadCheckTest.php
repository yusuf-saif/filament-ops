<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Adapters\Horizon\HorizonWorkloadCheck;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

it('returns unknown when Horizon is not installed', function (): void {
    $result = (new HorizonWorkloadCheck)->run();

    expect($result->status)->toBe(HealthStatus::Unknown)
        ->and($result->checkId)->toBe('horizon');
});

it('reports healthy, paused failed, and high-wait warning states', function (): void {
    $masterRepo = 'Laravel\\Horizon\\Contracts\\MasterSupervisorRepository';
    $workloadRepo = 'Laravel\\Horizon\\Contracts\\WorkloadRepository';

    // Healthy state
    $this->app->instance($masterRepo, new class
    {
        public function all(): array
        {
            return [(object) ['status' => 'running']];
        }
    });
    $this->app->instance($workloadRepo, new class
    {
        public function get(): array
        {
            return [['name' => 'default', 'wait' => 10]];
        }
    });

    expect((new HorizonWorkloadCheck)->run()->status)->toBe(HealthStatus::Healthy);

    // High wait time -> Warning
    $this->app->instance($workloadRepo, new class
    {
        public function get(): array
        {
            return [['name' => 'default', 'wait' => 120]];
        }
    });

    expect((new HorizonWorkloadCheck)->run()->status)->toBe(HealthStatus::Warning);

    // Paused -> Failed
    $this->app->instance($masterRepo, new class
    {
        public function all(): array
        {
            return [(object) ['status' => 'paused']];
        }
    });

    expect((new HorizonWorkloadCheck)->run()->status)->toBe(HealthStatus::Failed);
});
