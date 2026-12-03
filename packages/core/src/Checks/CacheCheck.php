<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Checks;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;
use YusufSaif\LaravelOpsCore\Contracts\HealthCheck;
use YusufSaif\LaravelOpsCore\DTO\CheckResult;

final class CacheCheck implements HealthCheck
{
    public function __construct(
        private readonly ?string $store = null,
    ) {}

    public function id(): string
    {
        return 'cache';
    }

    public function name(): string
    {
        return 'Cache Read/Write';
    }

    public function category(): string
    {
        return 'cache';
    }

    public function run(): CheckResult
    {
        $storeName = $this->store ?? config('cache.default');
        $key = 'laravel_ops_probe_'.Str::uuid()->toString();
        $expected = Str::random(16);

        try {
            $cache = Cache::store($this->store);
            $cache->put($key, $expected, 30);
            $actual = $cache->get($key);

            if ($actual !== $expected) {
                return CheckResult::failed(
                    summary: "Cache store [{$storeName}] returned an unexpected value.",
                    metadata: ['store' => $storeName],
                    checkId: $this->id(),
                    guidance: 'Check cache driver configuration and serialization settings.',
                );
            }

            return CheckResult::healthy(
                summary: "Cache store [{$storeName}] read/write succeeded.",
                metadata: ['store' => $storeName],
                checkId: $this->id(),
            );
        } catch (Throwable $exception) {
            return CheckResult::failed(
                summary: "Cache store [{$storeName}] failed.",
                metadata: [
                    'store' => $storeName,
                    'exception' => $exception::class,
                ],
                checkId: $this->id(),
                guidance: 'Verify cache service availability and credentials.',
            );
        } finally {
            try {
                Cache::store($this->store)->forget($key);
            } catch (Throwable) {
                // Best-effort cleanup.
            }
        }
    }
}
