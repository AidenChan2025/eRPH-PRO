<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolInvitation extends Model
{
    protected $fillable = [
        'school_id',
        'token',
        'recipient_email',
        'role',
        'status',
        'invited_by',
        'expires_at',
        'completed_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function isUsable(): bool
    {
        if ($this->status !== 'pending') {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
