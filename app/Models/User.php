<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'password',
        'otp_code_hash',
        'otp_expires_at',
        'role',
        'locality_id',
        'is_active',
    ];

    protected $hidden = ['password', 'remember_token', 'otp_code_hash'];

    protected $casts = [
        'is_active'        => 'boolean',
        'password'         => 'hashed',
        'email_verified_at' => 'datetime',
        'otp_expires_at'   => 'datetime',
    ];

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class);
    }
}