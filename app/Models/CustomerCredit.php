<?php

namespace App\Models;

use Database\Factories\CustomerCreditFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerCredit extends Model
{
    /** @use HasFactory<CustomerCreditFactory> */
    use HasFactory;

    protected $fillable = [
        'store_id',
        'customer_id',
        'sales_return_id',
        'reference',
        'amount',
        'remaining_amount',
        'issued_at',
        'note',
    ];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime'];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CustomerCreditRedemption::class);
    }
}
