<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Collectors;

use Illuminate\Queue\Events\JobFailed;
use YusufSaif\LaravelOpsCore\Models\Signal;
use YusufSaif\LaravelOpsCore\Support\MetadataRedactor;

final class FailedJobCollector
{
    public function __construct(
        private readonly MetadataRedactor $redactor = new MetadataRedactor,
    ) {}

    public function handle(JobFailed $event): void
    {
        if (! config('laravel-ops.collectors.failed_jobs', true)) {
            return;
        }

        $jobName = $event->job->resolveName();
        $exceptionClass = $event->exception::class;
        $queue = $event->job->getQueue();

        $fingerprint = hash('sha256', implode('|', [
            'failed_job',
            $event->connectionName,
            $queue,
            $jobName,
            $exceptionClass,
        ]));

        Signal::query()->create([
            'source' => 'failed_job',
            'severity' => 'failed',
            'fingerprint' => $fingerprint,
            'title' => "Job failed: {$jobName}",
            'summary' => "Queued job [{$jobName}] failed with [{$exceptionClass}].",
            'context' => $this->redactor->redact([
                'connection' => $event->connectionName,
                'queue' => $queue,
                'job' => $jobName,
                'exception' => $exceptionClass,
                'file' => $event->exception->getFile(),
                'line' => $event->exception->getLine(),
            ]),
            'occurred_at' => now()->toImmutable(),
        ]);
    }
}
