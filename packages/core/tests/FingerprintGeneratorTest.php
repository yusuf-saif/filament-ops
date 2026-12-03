<?php

declare(strict_types=1);

use YusufSaif\LaravelOpsCore\Incidents\FingerprintGenerator;

it('generates deterministic SHA-256 fingerprints across identical and distinct inputs', function (): void {
    $generator = new FingerprintGenerator;

    $a = $generator->forCheck('database', 'pgsql');
    $b = $generator->forCheck(' DATABASE ', 'PGSQL');
    $c = $generator->forCheck('cache', 'redis');

    expect($a)->toBe($b)
        ->and(strlen($a))->toBe(64)
        ->and($a)->not->toBe($c);

    $s1 = $generator->forSignal('failed_job', 'App\\Jobs\\SyncJob', 'default');
    $s2 = $generator->forSignal('failed_job', 'App\\Jobs\\SyncJob', 'high');

    expect($s1)->not->toBe($s2);
});
