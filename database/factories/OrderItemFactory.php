<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
final class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_variation_id' => ProductVariation::factory(),
            'product_id' => fn (array $attributes): string => ProductVariation::query()->findOrFail($attributes['product_variation_id'])->product_id,
            'product_name' => fake()->words(3, true),
            'variation_name' => null,
            'quantity' => 1,
            'unit_price' => '100.00',
            'total' => '100.00',
        ];
    }
}
