<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use YusufSaif\LaravelOpsCore\Checks\SchedulerHeartbeatCheck;

final class RecordSchedulerHeartbeatCommand extends Command
{
    protected $signature = 'ops:heartbeat';

    protected $description = 'Record the current Laravel scheduler heartbeat timestamp.';

    public function handle(): int
    {
        Cache::forever(SchedulerHeartbeatCheck::CACHE_KEY, time());

        $this->info('Scheduler heartbeat recorded.');

        return self::SUCCESS;
    }
}
