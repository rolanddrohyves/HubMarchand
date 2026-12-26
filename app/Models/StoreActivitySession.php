<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class StoreActivitySession extends Model
{
    protected $fillable = [
        'store_id',
        'user_id',
        'user_name',
        'user_email',
        'user_role',
        'session_reference',
        'start_type',
        'ip_address',
        'user_agent',
        'started_at',
        'last_activity_at',
        'ended_at',
        'end_reason',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function estimatedEndAt(): Carbon
    {
        return $this->last_activity_at->copy()->addMinutes((int) config('session.lifetime', 120));
    }

    public function reportEndAt(): ?Carbon
    {
        if ($this->ended_at !== null) {
            return $this->ended_at;
        }

        return $this->estimatedEndAt()->isPast() ? $this->estimatedEndAt() : null;
    }

    public function reportEndStatus(): string
    {
        if ($this->ended_at !== null) {
            return 'Déconnexion explicite';
        }

        return $this->reportEndAt() === null ? 'Session active' : 'Expiration estimée';
    }
}
