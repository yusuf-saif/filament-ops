<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Console;

use Illuminate\Console\Command;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;
use YusufSaif\LaravelOpsCore\Incidents\IncidentManager;
use YusufSaif\LaravelOpsCore\Repositories\CheckRunRepository;
use YusufSaif\LaravelOpsCore\Runner\HealthCheckRunner;

final class RunHealthChecksCommand extends Command
{
    protected $signature = 'ops:check
        {--check=* : Run only the specified check IDs}
        {--no-persist : Do not persist check results to the database}';

    protected $description = 'Run registered Laravel Ops health checks.';

    public function handle(HealthCheckRunner $runner, CheckRunRepository $repository, IncidentManager $incidents): int
    {
        /** @var list<string> $onlyIds */
        $onlyIds = array_values(array_filter((array) $this->option('check')));
        $results = $runner->runAll($onlyIds !== [] ? $onlyIds : null);

        if ($results === []) {
            $this->warn('No health checks registered.');

            return self::SUCCESS;
        }

        if (! $this->option('no-persist')) {
            $repository->storeMany($results);

            foreach ($results as $result) {
                $incidents->recordCheckResult($result);
            }
        }

        $rows = [];
        $hasFailure = false;

        foreach ($results as $id => $result) {
            if ($result->status === HealthStatus::Failed) {
                $hasFailure = true;
            }

            $rows[] = [
                $id,
                strtoupper($result->status->value),
                $result->summary,
                $result->durationMs !== null ? number_format($result->durationMs, 2).' ms' : '-',
            ];
        }

        $this->table(['Check', 'Status', 'Summary', 'Duration'], $rows);

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}
