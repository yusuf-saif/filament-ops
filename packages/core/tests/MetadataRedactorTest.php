<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Support\MetadataRedactor;

it('redacts sensitive keys recursively and case-insensitively', function (): void {
    $redactor = new MetadataRedactor;

    $result = $redactor->redact([
        'driver' => 'pgsql',
        'PASSWORD' => 'super-secret',
        'nested' => [
            'api_key' => 'key-123',
            'Authorization' => 'Bearer abc',
            'safe' => 42,
        ],
    ]);

    expect($result)->toBe([
        'driver' => 'pgsql',
        'PASSWORD' => '[REDACTED]',
        'nested' => [
            'api_key' => '[REDACTED]',
            'Authorization' => '[REDACTED]',
            'safe' => 42,
        ],
    ]);
});

it('truncates oversized strings', function (): void {
    $redactor = new MetadataRedactor(maxStringLength: 10);

    $result = $redactor->redact([
        'short' => 'ok',
        'long' => '123456789012345',
    ]);

    expect($result['short'])->toBe('ok')
        ->and($result['long'])->toBe('1234567890...[TRUNCATED]');
});
