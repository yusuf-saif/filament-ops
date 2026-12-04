<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Adapters\SpatieHealth\SpatieCheckBridge;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

it('maps Spatie check statuses and redacts metadata', function (string $spatieStatus, HealthStatus $expected): void {
    $fakeCheck = new class($spatieStatus)
    {
        public function __construct(private readonly string $statusValue) {}

        public function getName(): string
        {
            return 'UsedDiskSpace';
        }

        public function getLabel(): string
        {
            return 'Used Disk Space';
        }

        public function run(): object
        {
            return (object) [
                'status' => (object) ['value' => $this->statusValue],
                'notificationMessage' => 'Disk usage is '.$this->statusValue,
                'meta' => [
                    'usage' => 45,
                    'api_token' => 'secret-123',
                ],
            ];
        }
    };

    $bridge = new SpatieCheckBridge($fakeCheck);
    $result = $bridge->run();

    expect($bridge->id())->toBe('spatie:used_disk_space')
        ->and($bridge->name())->toBe('Used Disk Space')
        ->and($result->status)->toBe($expected)
        ->and($result->metadata)->toBe([
            'usage' => 45,
            'api_token' => '[REDACTED]',
        ]);
})->with([
    'ok' => ['ok', HealthStatus::Healthy],
    'warning' => ['warning', HealthStatus::Warning],
    'failed' => ['failed', HealthStatus::Failed],
    'crashed' => ['crashed', HealthStatus::Failed],
    'skipped' => ['skipped', HealthStatus::Unknown],
]);
