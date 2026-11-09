<?php

namespace Database\Factories;

use App\Models\CustomerCredit;
use App\Models\CustomerCreditRedemption;
use App\Models\SalesOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerCreditRedemption>
 */
class CustomerCreditRedemptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_credit_id' => CustomerCredit::factory(),
            'sales_order_id' => SalesOrder::factory(),
            'amount' => 1000,
        ];
    }
}
