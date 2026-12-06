<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Syndrome extends Model
{
    protected $fillable = ['code', 'label', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Tous les signalements où ce syndrome est déclaré (principal ou secondaire).
     */
    public function reports(): BelongsToMany
    {
        return $this->belongsToMany(Report::class, 'report_syndrome')
            ->withTimestamps();
    }

    /**
     * Signalements dont ce syndrome est le syndrome principal historique.
     */
    public function primaryReports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}