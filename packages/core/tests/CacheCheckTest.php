<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Checks\CacheCheck;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

it('passes when cache read/write succeeds', function (): void {
    $result = (new CacheCheck)->run();

    expect($result->status)->toBe(HealthStatus::Healthy)
        ->and($result->checkId)->toBe('cache')
        ->and($result->metadata)->toHaveKey('store');
});
