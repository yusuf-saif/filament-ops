<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Collectors;

use Illuminate\Log\Events\MessageLogged;
use Throwable;
use YusufSaif\LaravelOpsCore\Models\Signal;
use YusufSaif\LaravelOpsCore\Support\MetadataRedactor;

final class ExceptionCollector
{
    /** @var list<string> */
    private const CAPTURED_LEVELS = ['emergency', 'alert', 'critical', 'error'];

    private bool $recording = false;

    public function __construct(
        private readonly MetadataRedactor $redactor = new MetadataRedactor,
    ) {}

    public function handle(MessageLogged $event): void
    {
        if ($this->recording || ! config('laravel-ops.collectors.exceptions', true)) {
            return;
        }

        if (! in_array(strtolower($event->level), self::CAPTURED_LEVELS, true)) {
            return;
        }

        $this->recording = true;

        try {
            $exception = $event->context['exception'] ?? null;
            $exceptionClass = $exception instanceof Throwable ? $exception::class : null;
            $file = $exception instanceof Throwable ? $exception->getFile() : null;
            $line = $exception instanceof Throwable ? $exception->getLine() : null;

            $title = $exceptionClass !== null
                ? "Exception: {$exceptionClass}"
                : "Log [{$event->level}]";

            $fingerprint = hash('sha256', implode('|', [
                'exception',
                $event->level,
                $exceptionClass ?? $event->message,
                (string) $file,
                (string) $line,
            ]));

            $context = $this->redactor->redact(array_filter([
                'level' => $event->level,
                'exception' => $exceptionClass,
                'file' => $file,
                'line' => $line,
                'context' => array_diff_key($event->context, ['exception' => true]),
            ], static fn (mixed $value): bool => $value !== null && $value !== []));

            Signal::query()->create([
                'source' => 'exception',
                'severity' => $event->level,
                'fingerprint' => $fingerprint,
                'title' => $title,
                'summary' => mb_substr($event->message, 0, 500),
                'context' => $context,
                'occurred_at' => now()->toImmutable(),
            ]);
        } catch (Throwable) {
            // Never let collector persistence failures trigger recursive logging.
        } finally {
            $this->recording = false;
        }
    }
}
