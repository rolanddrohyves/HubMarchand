<?php

namespace Database\Factories;

use App\Models\B2bDocument;
use App\Models\B2bPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<B2bPayment>
 */
class B2bPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'b2b_document_id' => B2bDocument::factory(),
            'recorded_by' => User::factory(),
            'amount' => 1000,
            'payment_method' => 'cash',
            'paid_at' => today(),
            'note' => null,
        ];
    }
}
