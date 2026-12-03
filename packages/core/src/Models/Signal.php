<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Models;

use Illuminate\Database\Eloquent\Model;

final class Signal extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'ops_signals';

    protected $fillable = [
        'source',
        'severity',
        'fingerprint',
        'title',
        'summary',
        'context',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'occurred_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('laravel-ops.connection') ?? parent::getConnectionName();
    }
}
