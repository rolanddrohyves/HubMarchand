<?php

namespace App\Models;

use Database\Factories\AccountingEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingEntry extends Model
{
    /** @use HasFactory<AccountingEntryFactory> */
    use HasFactory;

    protected $fillable = [
        'store_id',
        'recorded_by',
        'entry_date',
        'reference',
        'label',
        'debit_account',
        'credit_account',
        'amount',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'amount' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
