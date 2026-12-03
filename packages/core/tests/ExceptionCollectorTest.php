<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use YusufSaif\LaravelOpsCore\Collectors\ExceptionCollector;
use YusufSaif\LaravelOpsCore\LaravelOpsCoreServiceProvider;
use YusufSaif\LaravelOpsCore\Models\Signal;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->app->register(LaravelOpsCoreServiceProvider::class);
    $this->artisan('migrate');
});

it('captures error logs with redacted context and ignores info logs', function (): void {
    $collector = new ExceptionCollector;

    $collector->handle(new MessageLogged('info', 'Just info', ['user_id' => 1]));
    expect(Signal::query()->count())->toBe(0);

    $collector->handle(new MessageLogged('error', 'Payment failed', [
        'exception' => new RuntimeException('Gateway error'),
        'api_token' => 'tok_live_123',
        'order_id' => 99,
    ]));

    $signal = Signal::query()->first();

    expect($signal)->not->toBeNull()
        ->and($signal->source)->toBe('exception')
        ->and($signal->severity)->toBe('error')
        ->and($signal->context['context']['api_token'])->toBe('[REDACTED]')
        ->and($signal->context['context']['order_id'])->toBe(99);
});
