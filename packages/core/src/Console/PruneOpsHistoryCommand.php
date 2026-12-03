<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Console;

use Illuminate\Console\Command;
use YusufSaif\LaravelOpsCore\Enums\IncidentStatus;
use YusufSaif\LaravelOpsCore\Models\CheckRun;
use YusufSaif\LaravelOpsCore\Models\Incident;
use YusufSaif\LaravelOpsCore\Models\Signal;

final class PruneOpsHistoryCommand extends Command
{
    protected $signature = 'ops:prune
        {--check-runs-days= : Override retention days for check runs}
        {--signals-days= : Override retention days for signals}
        {--incidents-days= : Override retention days for resolved incidents}';

    protected $description = 'Prune old Laravel Ops check runs and signals.';

    public function handle(): int
    {
        $checkRunsDays = (int) ($this->option('check-runs-days') ?? config('laravel-ops.retention.check_runs_days', 14));
        $signalsDays = (int) ($this->option('signals-days') ?? config('laravel-ops.retention.signals_days', 30));
        $incidentsDays = (int) ($this->option('incidents-days') ?? config('laravel-ops.retention.incidents_days', 90));

        $checkRunsDeleted = $this->pruneModel(
            CheckRun::class,
            'checked_at',
            now()->subDays($checkRunsDays),
        );

        $signalsDeleted = $this->pruneModel(
            Signal::class,
            'occurred_at',
            now()->subDays($signalsDays),
        );

        $incidentsDeleted = $this->pruneResolvedIncidents(now()->subDays($incidentsDays));

        $this->info("Pruned {$checkRunsDeleted} check run(s), {$signalsDeleted} signal(s), and {$incidentsDeleted} resolved incident(s).");

        return self::SUCCESS;
    }

    private function pruneResolvedIncidents(\DateTimeInterface $cutoff): int
    {
        $totalDeleted = 0;

        do {
            $ids = Incident::query()
                ->where('status', IncidentStatus::Resolved->value)
                ->where('resolved_at', '<', $cutoff)
                ->limit(500)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $deleted = Incident::query()->whereIn('id', $ids)->delete();
            $totalDeleted += $deleted;
        } while ($deleted > 0);

        return $totalDeleted;
    }

    /**
     * @param  class-string<CheckRun|Signal>  $modelClass
     */
    private function pruneModel(string $modelClass, string $column, \DateTimeInterface $cutoff): int
    {
        $totalDeleted = 0;

        do {
            $ids = $modelClass::query()
                ->where($column, '<', $cutoff)
                ->limit(500)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $deleted = $modelClass::query()->whereIn('id', $ids)->delete();
            $totalDeleted += $deleted;
        } while ($deleted > 0);

        return $totalDeleted;
    }
}
