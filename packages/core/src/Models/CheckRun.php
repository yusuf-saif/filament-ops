<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Models;

use Illuminate\Database\Eloquent\Model;
use YusufSaif\LaravelOpsCore\Enums\HealthStatus;

final class CheckRun extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'ops_check_runs';

    protected $fillable = [
        'check_id',
        'status',
        'summary',
        'guidance',
        'metadata',
        'duration_ms',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => HealthStatus::class,
            'metadata' => 'array',
            'duration_ms' => 'float',
            'checked_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('laravel-ops.connection') ?? parent::getConnectionName();
    }
}
