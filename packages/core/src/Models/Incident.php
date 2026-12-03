<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use YusufSaif\LaravelOpsCore\Enums\IncidentSeverity;
use YusufSaif\LaravelOpsCore\Enums\IncidentStatus;

final class Incident extends Model
{
    protected $table = 'ops_incidents';

    protected $fillable = [
        'code',
        'fingerprint',
        'source',
        'check_id',
        'severity',
        'status',
        'title',
        'summary',
        'guidance',
        'metadata',
        'occurrence_count',
        'acknowledged_by',
        'acknowledged_at',
        'resolved_by',
        'resolved_at',
        'last_notified_at',
        'first_seen_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'severity' => IncidentSeverity::class,
            'status' => IncidentStatus::class,
            'metadata' => 'array',
            'occurrence_count' => 'integer',
            'acknowledged_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
            'last_notified_at' => 'immutable_datetime',
            'first_seen_at' => 'immutable_datetime',
            'last_seen_at' => 'immutable_datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('laravel-ops.connection') ?? parent::getConnectionName();
    }

    /**
     * @return HasMany<IncidentEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(IncidentEvent::class, 'incident_id')->orderBy('id');
    }
}
