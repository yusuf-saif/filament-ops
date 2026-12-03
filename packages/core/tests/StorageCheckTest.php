<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use YusufSaif\LaravelOpsCore\Checks\StorageCheck;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

it('passes when storage disk is writable and cleans up probe file', function (): void {
    Storage::fake('local');

    $result = (new StorageCheck('local'))->run();

    expect($result->status)->toBe(HealthStatus::Healthy)
        ->and($result->checkId)->toBe('storage')
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});
