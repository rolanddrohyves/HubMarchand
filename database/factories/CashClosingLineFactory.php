<?php

namespace Database\Factories;

use App\Models\CashClosing;
use App\Models\CashClosingLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashClosingLine>
 */
class CashClosingLineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cash_closing_id' => CashClosing::factory(),
            'payment_method' => 'cash',
            'expected_amount' => 0,
            'refund_amount' => 0,
            'counted_amount' => 0,
            'variance_amount' => 0,
        ];
    }
}
