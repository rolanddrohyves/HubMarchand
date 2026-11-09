<?php

namespace Database\Factories;

use App\Models\SalesOrder;
use App\Models\SalesReturn;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesReturn>
 */
class SalesReturnFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'sales_order_id' => SalesOrder::factory(),
            'processed_by' => User::factory(),
            'reference' => 'RET-'.fake()->unique()->numerify('########'),
            'reason' => fake()->sentence(),
            'total_amount' => 1000,
            'debt_reduction_amount' => 1000,
            'cash_refund_amount' => 0,
            'credit_issued_amount' => 0,
            'processed_at' => now(),
        ];
    }
}
