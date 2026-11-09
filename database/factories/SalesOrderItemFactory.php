<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesOrderItem>
 */
class SalesOrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sales_order_id' => SalesOrder::factory(),
            'product_id' => Product::factory(),
            'quantity' => 1,
            'original_unit_price' => 1000,
            'unit_price' => 1000,
            'discount_type' => 'none',
            'discount_value' => 0,
            'discount_amount' => 0,
            'unit_cost' => 600,
            'line_total' => 1000,
        ];
    }
}
