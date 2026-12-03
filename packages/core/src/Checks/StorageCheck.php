<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Checks;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;

final class StorageCheck implements HealthCheck
{
    public function __construct(
        private readonly ?string $disk = null,
        private readonly float $warningUsedPercent = 80.0,
        private readonly float $failedUsedPercent = 95.0,
    ) {}

    public function id(): string
    {
        return 'storage';
    }

    public function name(): string
    {
        return 'Storage Availability';
    }

    public function category(): string
    {
        return 'storage';
    }

    public function run(): CheckResult
    {
        $diskName = $this->disk ?? config('filesystems.default');
        $probePath = '.laravel-ops-probe-'.Str::uuid()->toString().'.tmp';
        $payload = 'ops-probe';

        try {
            $storage = Storage::disk($diskName);

            if (! $storage->put($probePath, $payload)) {
                return CheckResult::failed(
                    summary: "Storage disk [{$diskName}] could not write probe file.",
                    metadata: ['disk' => $diskName],
                    checkId: $this->id(),
                    guidance: 'Check disk permissions and available space.',
                );
            }

            if ($storage->get($probePath) !== $payload) {
                return CheckResult::failed(
                    summary: "Storage disk [{$diskName}] could not verify probe file contents.",
                    metadata: ['disk' => $diskName],
                    checkId: $this->id(),
                    guidance: 'Verify filesystem integrity and driver configuration.',
                );
            }

            $metadata = ['disk' => $diskName];
            $usedPercent = $this->measureLocalDiskUsagePercent($diskName);

            if ($usedPercent !== null) {
                $metadata['used_percent'] = $usedPercent;

                if ($usedPercent >= $this->failedUsedPercent) {
                    return CheckResult::failed(
                        summary: "Storage disk [{$diskName}] usage is critical ({$usedPercent}%).",
                        metadata: $metadata,
                        checkId: $this->id(),
                        guidance: 'Free up disk space or expand storage capacity immediately.',
                    );
                }

                if ($usedPercent >= $this->warningUsedPercent) {
                    return CheckResult::warning(
                        summary: "Storage disk [{$diskName}] usage is high ({$usedPercent}%).",
                        metadata: $metadata,
                        checkId: $this->id(),
                        guidance: 'Consider pruning old logs, backups, or temporary files.',
                    );
                }
            }

            return CheckResult::healthy(
                summary: "Storage disk [{$diskName}] is writable and healthy.",
                metadata: $metadata,
                checkId: $this->id(),
            );
        } catch (Throwable $exception) {
            return CheckResult::failed(
                summary: "Storage disk [{$diskName}] check failed.",
                metadata: [
                    'disk' => $diskName,
                    'exception' => $exception::class,
                ],
                checkId: $this->id(),
                guidance: 'Verify storage driver configuration and permissions.',
            );
        } finally {
            try {
                Storage::disk($diskName)->delete($probePath);
            } catch (Throwable) {
                // Best-effort cleanup.
            }
        }
    }

    private function measureLocalDiskUsagePercent(string $diskName): ?float
    {
        $root = config("filesystems.disks.{$diskName}.root");

        if (! is_string($root) || ! is_dir($root)) {
            return null;
        }

        $total = @disk_total_space($root);
        $free = @disk_free_space($root);

        if ($total === false || $free === false || $total <= 0) {
            return null;
        }

        return round((($total - $free) / $total) * 100, 1);
    }
}
