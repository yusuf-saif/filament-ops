<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Repositories;

use YusufSaif\LaravelOpsCore\DTO\CheckResult;
use YusufSaif\LaravelOpsCore\Models\CheckRun;

final class CheckRunRepository
{
    public function store(CheckResult $result): CheckRun
    {
        return CheckRun::query()->create([
            'check_id' => $result->checkId ?? 'unknown',
            'status' => $result->status,
            'summary' => $result->summary,
            'guidance' => $result->guidance,
            'metadata' => $result->metadata,
            'duration_ms' => $result->durationMs,
            'checked_at' => $result->checkedAt ?? now()->toImmutable(),
        ]);
    }

    /**
     * @param  array<string, CheckResult>  $results
     */
    public function storeMany(array $results): void
    {
        foreach ($results as $result) {
            $this->store($result);
        }
    }
}
