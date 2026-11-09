<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerCredit;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerCredit>
 */
class CustomerCreditFactory extends Factory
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
            'customer_id' => Customer::factory(),
            'sales_return_id' => null,
            'reference' => 'AV-'.fake()->unique()->numerify('########'),
            'amount' => 1000,
            'remaining_amount' => 1000,
            'issued_at' => now(),
            'note' => null,
        ];
    }
}
