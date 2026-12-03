<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class IncidentEvent extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'ops_incident_events';

    protected $fillable = [
        'incident_id',
        'type',
        'actor_type',
        'actor_id',
        'note',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('laravel-ops.connection') ?? parent::getConnectionName();
    }

    /**
     * @return BelongsTo<Incident, $this>
     */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'incident_id');
    }
}
