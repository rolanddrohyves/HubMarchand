<?php

namespace App\Models;

use Database\Factories\CustomerCreditRedemptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCreditRedemption extends Model
{
    /** @use HasFactory<CustomerCreditRedemptionFactory> */
    use HasFactory;

    protected $fillable = ['customer_credit_id', 'sales_order_id', 'amount'];

    public function customerCredit(): BelongsTo
    {
        return $this->belongsTo(CustomerCredit::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }
}
