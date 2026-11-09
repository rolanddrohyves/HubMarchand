<?php

namespace Database\Factories;

use App\Models\B2bDocument;
use App\Models\Customer;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<B2bDocument>
 */
class B2bDocumentFactory extends Factory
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
            'number' => 'INV-'.fake()->unique()->numerify('######'),
            'type' => 'invoice',
            'status' => 'sent',
            'issued_at' => today(),
            'subtotal' => 1000,
            'tax_base_amount' => 1000,
            'total_amount' => 1000,
            'paid_amount' => 0,
        ];
    }

    public function forStore(Store $store): static
    {
        return $this->state(fn (): array => [
            'store_id' => $store->id,
            'customer_id' => Customer::factory()->for($store),
        ]);
    }
}
