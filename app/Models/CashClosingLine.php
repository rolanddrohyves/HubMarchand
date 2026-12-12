<?php

namespace App\Models;

use Database\Factories\CashClosingLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashClosingLine extends Model
{
    /** @use HasFactory<CashClosingLineFactory> */
    use HasFactory;

    protected $fillable = ['cash_closing_id', 'payment_method', 'expected_amount', 'opening_amount', 'refund_amount', 'counted_amount', 'variance_amount'];

    public function closing(): BelongsTo
    {
        return $this->belongsTo(CashClosing::class, 'cash_closing_id');
    }
}
