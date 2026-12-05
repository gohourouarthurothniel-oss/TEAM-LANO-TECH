<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'alert_id',
        'user_id',
        'from_status',
        'to_status',
        'comment',
        'snapshot',
    ];

    protected $casts = [
        'snapshot' => 'array',
    ];

    public function alert(): BelongsTo
    {
        return $this->belongsTo(Alert::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}