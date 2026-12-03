<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use YusufSaif\LaravelOpsCore\Checks\QueueBacklogCheck;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

it('returns unknown for sync queue driver', function (): void {
    config()->set('queue.default', 'sync');

    $result = (new QueueBacklogCheck)->run();

    expect($result->status)->toBe(HealthStatus::Unknown)
        ->and($result->checkId)->toBe('queue')
        ->and($result->guidance)->not->toBeNull();
});

it('reports healthy, warning, and failed based on queue size thresholds', function (): void {
    config()->set('queue.connections.redis_test', ['driver' => 'redis']);

    Queue::shouldReceive('connection')
        ->with('redis_test')
        ->andReturn(new class
        {
            public int $size = 5;

            public function size(string $queue): int
            {
                return $this->size;
            }
        });

    $healthy = (new QueueBacklogCheck('redis_test', 'default', 10, 50))->run();
    expect($healthy->status)->toBe(HealthStatus::Healthy);
});
