<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Incidents;

use Illuminate\Support\Facades\DB;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;
use YusufSaif\LaravelOpsCore\Enums\IncidentSeverity;
use YusufSaif\LaravelOpsCore\Enums\IncidentStatus;
use YusufSaif\LaravelOpsCore\Exceptions\InvalidIncidentTransitionException;
use YusufSaif\LaravelOpsCore\Models\Incident;
use YusufSaif\LaravelOpsCore\Models\IncidentEvent;
use YusufSaif\LaravelOpsCore\Models\Signal;
use YusufSaif\LaravelOpsCore\Notifications\NotificationDispatcher;
use YusufSaif\LaravelOpsCore\Support\MetadataRedactor;

final class IncidentManager
{
    public function __construct(
        private readonly FingerprintGenerator $fingerprints = new FingerprintGenerator,
        private readonly MetadataRedactor $redactor = new MetadataRedactor,
        private readonly NotificationDispatcher $dispatcher = new NotificationDispatcher,
    ) {}

    public function recordCheckResult(CheckResult $result, ?string $checkName = null): ?Incident
    {
        if (! config('laravel-ops.incidents.enabled', true)) {
            return null;
        }

        $checkId = $result->checkId ?? 'unknown';

        if ($result->status === HealthStatus::Healthy) {
            return $this->resolveActiveCheckIncident($checkId, $result->summary);
        }

        if (! $result->status->isProblem()) {
            return null;
        }

        $fingerprint = $this->fingerprints->forCheck($checkId);
        $severity = IncidentSeverity::fromHealthStatus($result->status);
        $title = $checkName !== null ? "{$checkName} ({$checkId})" : "Health check [{$checkId}]";

        return $this->recordFailure(
            fingerprint: $fingerprint,
            source: 'check',
            checkId: $checkId,
            severity: $severity,
            title: $title,
            summary: $result->summary,
            guidance: $result->guidance,
            metadata: $result->metadata,
        );
    }

    public function recordSignal(Signal $signal): ?Incident
    {
        if (! config('laravel-ops.incidents.enabled', true)) {
            return null;
        }

        $severity = match ($signal->severity) {
            'emergency', 'alert', 'critical', 'failed' => IncidentSeverity::Critical,
            'warning' => IncidentSeverity::Warning,
            default => IncidentSeverity::Info,
        };

        return $this->recordFailure(
            fingerprint: $signal->fingerprint,
            source: $signal->source,
            checkId: null,
            severity: $severity,
            title: $signal->title,
            summary: $signal->summary,
            guidance: null,
            metadata: $signal->context ?? [],
        );
    }

    public function acknowledge(Incident $incident, string|int|null $actorId = null, ?string $note = null): Incident
    {
        if (! in_array($incident->status, [IncidentStatus::Open, IncidentStatus::Reopened], true)) {
            throw InvalidIncidentTransitionException::cannotTransition($incident->status, 'acknowledge');
        }

        return DB::connection(config('laravel-ops.connection'))->transaction(function () use ($incident, $actorId, $note): Incident {
            $incident->forceFill([
                'status' => IncidentStatus::Acknowledged,
                'acknowledged_by' => $actorId !== null ? (string) $actorId : null,
                'acknowledged_at' => now()->toImmutable(),
            ])->save();

            $this->logEvent($incident, 'acknowledged', $actorId !== null ? 'user' : 'system', $actorId, $note);

            return $incident->refresh();
        });
    }

    public function resolve(Incident $incident, string|int|null $actorId = null, ?string $note = null): Incident
    {
        if ($incident->status === IncidentStatus::Resolved) {
            throw InvalidIncidentTransitionException::cannotTransition($incident->status, 'resolve');
        }

        return DB::connection(config('laravel-ops.connection'))->transaction(function () use ($incident, $actorId, $note): Incident {
            $incident->forceFill([
                'status' => IncidentStatus::Resolved,
                'resolved_by' => $actorId !== null ? (string) $actorId : null,
                'resolved_at' => now()->toImmutable(),
            ])->save();

            $this->logEvent($incident, 'resolved', $actorId !== null ? 'user' : 'system', $actorId, $note);

            return $incident->refresh();
        });
    }

    public function reopen(Incident $incident, string|int|null $actorId = null, ?string $note = null): Incident
    {
        if ($incident->status !== IncidentStatus::Resolved) {
            throw InvalidIncidentTransitionException::cannotTransition($incident->status, 'reopen');
        }

        return DB::connection(config('laravel-ops.connection'))->transaction(function () use ($incident, $actorId, $note): Incident {
            $incident->forceFill([
                'status' => IncidentStatus::Reopened,
                'resolved_by' => null,
                'resolved_at' => null,
            ])->save();

            $this->logEvent($incident, 'reopened', $actorId !== null ? 'user' : 'system', $actorId, $note);

            return $incident->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordFailure(
        string $fingerprint,
        string $source,
        ?string $checkId,
        IncidentSeverity $severity,
        string $title,
        string $summary,
        ?string $guidance,
        array $metadata,
    ): Incident {
        $redactedMetadata = $this->redactor->redact($metadata);
        $now = now()->toImmutable();

        [$incident, $trigger, $bypassCooldown] = DB::connection(config('laravel-ops.connection'))->transaction(
            function () use ($fingerprint, $source, $checkId, $severity, $title, $summary, $guidance, $redactedMetadata, $now): array {
                $active = Incident::query()
                    ->where('fingerprint', $fingerprint)
                    ->whereIn('status', [
                        IncidentStatus::Open->value,
                        IncidentStatus::Acknowledged->value,
                        IncidentStatus::Reopened->value,
                    ])
                    ->latest('id')
                    ->first();

                if ($active !== null) {
                    $escalated = $severity->weight() > $active->severity->weight();

                    $active->forceFill([
                        'severity' => $escalated ? $severity : $active->severity,
                        'summary' => $summary,
                        'guidance' => $guidance ?? $active->guidance,
                        'metadata' => $redactedMetadata,
                        'occurrence_count' => $active->occurrence_count + 1,
                        'last_seen_at' => $now,
                    ])->save();

                    $this->logEvent($active, 'occurrence_recorded', 'system', null, $summary);

                    if ($escalated) {
                        $this->logEvent($active, 'escalated', 'system', null, "Severity escalated to [{$severity->value}].");

                        return [$active->refresh(), 'escalated', true];
                    }

                    return [$active->refresh(), 'occurrence_recorded', false];
                }

                $reopenWindowMinutes = (int) config('laravel-ops.incidents.reopen_window_minutes', 60);
                if ($reopenWindowMinutes > 0) {
                    $recentlyResolved = Incident::query()
                        ->where('fingerprint', $fingerprint)
                        ->where('status', IncidentStatus::Resolved->value)
                        ->where('resolved_at', '>=', $now->subMinutes($reopenWindowMinutes))
                        ->latest('id')
                        ->first();

                    if ($recentlyResolved !== null) {
                        $recentlyResolved->forceFill([
                            'status' => IncidentStatus::Reopened,
                            'severity' => $severity,
                            'summary' => $summary,
                            'guidance' => $guidance ?? $recentlyResolved->guidance,
                            'metadata' => $redactedMetadata,
                            'occurrence_count' => $recentlyResolved->occurrence_count + 1,
                            'resolved_by' => null,
                            'resolved_at' => null,
                            'last_seen_at' => $now,
                        ])->save();

                        $this->logEvent($recentlyResolved, 'reopened', 'system', null, $summary);

                        return [$recentlyResolved->refresh(), 'reopened', true];
                    }
                }

                $incident = Incident::query()->create([
                    'code' => $this->nextCode(),
                    'fingerprint' => $fingerprint,
                    'source' => $source,
                    'check_id' => $checkId,
                    'severity' => $severity,
                    'status' => IncidentStatus::Open,
                    'title' => $title,
                    'summary' => $summary,
                    'guidance' => $guidance,
                    'metadata' => $redactedMetadata,
                    'occurrence_count' => 1,
                    'first_seen_at' => $now,
                    'last_seen_at' => $now,
                ]);

                $this->logEvent($incident, 'detected', 'system', null, $summary);

                return [$incident, 'detected', true];
            }
        );

        if (in_array($trigger, ['detected', 'escalated', 'reopened'], true)) {
            $this->dispatcher->dispatch($incident, $trigger, $bypassCooldown);
        }

        return $incident;
    }

    private function resolveActiveCheckIncident(string $checkId, string $recoverySummary): ?Incident
    {
        if (! config('laravel-ops.incidents.auto_resolve_on_recovery', true)) {
            return null;
        }

        $fingerprint = $this->fingerprints->forCheck($checkId);

        $active = Incident::query()
            ->where('fingerprint', $fingerprint)
            ->whereIn('status', [
                IncidentStatus::Open->value,
                IncidentStatus::Acknowledged->value,
                IncidentStatus::Reopened->value,
            ])
            ->latest('id')
            ->first();

        if ($active === null) {
            return null;
        }

        $resolved = DB::connection(config('laravel-ops.connection'))->transaction(function () use ($active, $recoverySummary): Incident {
            $active->forceFill([
                'status' => IncidentStatus::Resolved,
                'resolved_by' => 'system',
                'resolved_at' => now()->toImmutable(),
            ])->save();

            $this->logEvent($active, 'auto_resolved', 'system', 'system', $recoverySummary);

            return $active->refresh();
        });

        if (config('laravel-ops.notifications.notify_on_recovery', true)) {
            $this->dispatcher->dispatch($resolved, 'resolved', true);
        }

        return $resolved;
    }

    private function nextCode(): string
    {
        $nextNumber = ((int) Incident::query()->max('id')) + 1;

        return sprintf('INC-%06d', $nextNumber);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function logEvent(
        Incident $incident,
        string $type,
        string $actorType,
        string|int|null $actorId,
        ?string $note = null,
        array $metadata = [],
    ): void {
        IncidentEvent::query()->create([
            'incident_id' => $incident->id,
            'type' => $type,
            'actor_type' => $actorType,
            'actor_id' => $actorId !== null ? (string) $actorId : null,
            'note' => $note,
            'metadata' => $metadata !== [] ? $this->redactor->redact($metadata) : null,
            'created_at' => now()->toImmutable(),
        ]);
    }
}
