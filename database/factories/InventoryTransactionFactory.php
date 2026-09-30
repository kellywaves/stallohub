<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InventoryTransactionType;
use App\Models\InventoryTransaction;
use App\Models\ProductVariation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Creates raw ledger rows without updating stock_quantity; use RecordInventoryTransaction in behaviour tests.
 *
 * @extends Factory<InventoryTransaction>
 */
final class InventoryTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variation_id' => ProductVariation::factory(),
            'product_id' => fn (array $attributes): string => ProductVariation::query()->findOrFail($attributes['product_variation_id'])->product_id,
            'business_id' => fn (array $attributes): string => ProductVariation::query()->findOrFail($attributes['product_variation_id'])->product->business_id,
            'type' => InventoryTransactionType::Purchase,
            'quantity' => fake()->numberBetween(1, 50),
            'notes' => null,
        ];
    }
}
