<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Adapters\Pulse\PulseLinkResolver;
use YusufSaif\LaravelOpsCore\Adapters\Telescope\TelescopeLinkResolver;
use YusufSaif\LaravelOpsCore\Models\Incident;

it('gracefully returns null when Pulse or Telescope are not installed', function (): void {
    $pulse = new PulseLinkResolver;
    $telescope = new TelescopeLinkResolver;

    $incident = new Incident([
        'source' => 'exception',
        'check_id' => null,
    ]);

    expect($pulse->isAvailable())->toBeFalse()
        ->and($pulse->resolveUrl())->toBeNull()
        ->and($telescope->isAvailable())->toBeFalse()
        ->and($telescope->resolveForIncident($incident))->toBeNull();
});
