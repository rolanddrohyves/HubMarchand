<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreMessage extends Model
{
    protected $fillable = [
        'sender_id',
        'body',
        'message_type',
        'reminder_days',
        'subscription_ends_at',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'reminder_days' => 'integer',
            'subscription_ends_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
