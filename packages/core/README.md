# Laravel Ops Core

Framework-level monitoring engine, native health checks, signal collectors, incident lifecycle engine, and escalation notifications for Laravel.

## Installation

```bash
composer require yusuf-saif/laravel-ops-core
php artisan vendor:publish --tag=laravel-ops-config
php artisan migrate
```

## Quick Start

Register checks in `config/laravel-ops.php`:

```php
'checks' => [
    \YusufSaif\LaravelOpsCore\Checks\DatabaseCheck::class,
    \YusufSaif\LaravelOpsCore\Checks\CacheCheck::class,
    \YusufSaif\LaravelOpsCore\Checks\StorageCheck::class,
    \YusufSaif\LaravelOpsCore\Checks\QueueBacklogCheck::class,
    \YusufSaif\LaravelOpsCore\Checks\SchedulerHeartbeatCheck::class,
],
```

Schedule commands in `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('ops:heartbeat')->everyMinute();
Schedule::command('ops:check')->everyFiveMinutes();
Schedule::command('ops:prune')->daily();
```
