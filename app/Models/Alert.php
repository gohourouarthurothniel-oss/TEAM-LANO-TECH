<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alert extends Model
{
    protected $fillable = [
        'locality_id',
        'syndrome_id',
        'status',
        'recent_cases',
        'ref_mean',
        'threshold',
        'params_snapshot',
        'detected_at',
        'decided_by',
        'decided_at',
    ];

    protected $casts = [
        'ref_mean'        => 'float',
        'threshold'       => 'float',
        'params_snapshot' => 'array',
        'detected_at'     => 'datetime',
        'decided_at'      => 'datetime',
    ];

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class);
    }

    public function syndrome(): BelongsTo
    {
        return $this->belongsTo(Syndrome::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AlertEvent::class);
    }
}