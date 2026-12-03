<?php

declare(strict_types=1);

use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobFailed;
use YusufSaif\LaravelOpsCore\Collectors\FailedJobCollector;
use YusufSaif\LaravelOpsCore\LaravelOpsCoreServiceProvider;
use YusufSaif\LaravelOpsCore\Models\Signal;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->app->register(LaravelOpsCoreServiceProvider::class);
    $this->artisan('migrate');
});

it('records a redacted signal when a queued job fails', function (): void {
    $job = Mockery::mock(Job::class);
    $job->shouldReceive('resolveName')->andReturn('App\\Jobs\\SendInvoiceJob');
    $job->shouldReceive('getQueue')->andReturn('emails');

    $event = new JobFailed('redis', $job, new RuntimeException('SMTP password=secret'));

    (new FailedJobCollector)->handle($event);

    $signal = Signal::query()->first();

    expect($signal)->not->toBeNull()
        ->and($signal->source)->toBe('failed_job')
        ->and($signal->severity)->toBe('failed')
        ->and($signal->title)->toBe('Job failed: App\\Jobs\\SendInvoiceJob')
        ->and($signal->summary)->not->toContain('secret')
        ->and($signal->context['queue'])->toBe('emails')
        ->and($signal->context['exception'])->toBe(RuntimeException::class);
});
