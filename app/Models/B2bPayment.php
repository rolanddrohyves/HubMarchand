<?php

namespace App\Models;

use Database\Factories\B2bPaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class B2bPayment extends Model
{
    /** @use HasFactory<B2bPaymentFactory> */
    use HasFactory;

    protected $fillable = ['b2b_document_id', 'recorded_by', 'amount', 'payment_method', 'paid_at', 'note'];

    protected function casts(): array
    {
        return ['paid_at' => 'date'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(B2bDocument::class, 'b2b_document_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
