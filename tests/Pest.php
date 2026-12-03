<?php

declare(strict_types=1);

use Orchestra\Testbench\TestCase;
use YusufSaif\LaravelOpsCore\LaravelOpsCoreServiceProvider;

uses(TestCase::class)->in('../packages/core/tests', '../packages/filament/tests');

function getCorePackageProviders(): array
{
    return [
        LaravelOpsCoreServiceProvider::class,
    ];
}
