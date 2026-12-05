<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $timestamps = false;

    protected $fillable = ['key', 'value', 'updated_by', 'updated_at'];

    protected $casts = [
        'updated_at' => 'datetime',
    ];
}