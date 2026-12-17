<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Download extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'drop_id',
        'ip_address',
        'user_agent',
    ];

    public function drop(): BelongsTo
    {
        return $this->belongsTo(Drop::class);
    }
}
