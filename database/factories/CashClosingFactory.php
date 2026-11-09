<?php

namespace Database\Factories;

use App\Models\CashClosing;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashClosing>
 */
class CashClosingFactory extends Factory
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
            'closed_by' => User::factory(),
            'closed_on' => today()->toDateString(),
            'note' => null,
        ];
    }
}
