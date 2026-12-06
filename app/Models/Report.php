<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Report extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'public_token',
        'locality_id',
        'syndrome_id',
        'onset_date',
        'reported_on',
        'age_group',
        'sex',
        'household_count',
        'source',
        'reporter_user_id',
        'severity_signs',
        'vigilance_level',
        'is_demo',
    ];

    protected $casts = [
        'onset_date'     => 'date',
        'reported_on'    => 'date',
        'severity_signs' => 'array',
        'is_demo'        => 'boolean',
    ];

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class);
    }

    public function syndrome(): BelongsTo
    {
        return $this->belongsTo(Syndrome::class);
    }

    public function syndromes(): BelongsToMany
    {
        return $this->belongsToMany(Syndrome::class, 'report_syndrome')
            ->withTimestamps();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }
}