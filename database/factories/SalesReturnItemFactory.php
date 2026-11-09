<?php

namespace Database\Factories;

use App\Models\SalesOrderItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesReturnItem>
 */
class SalesReturnItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sales_return_id' => SalesReturn::factory(),
            'sales_order_item_id' => SalesOrderItem::factory(),
            'product_name' => fake()->words(2, true),
            'quantity' => 1,
            'unit_price' => 1000,
            'unit_cost' => 600,
            'line_total' => 1000,
        ];
    }
}
