<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
final class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'category_id' => fn (array $attributes): Category => Category::factory()->create(['business_id' => $attributes['business_id']]),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'price' => fake()->randomFloat(2, 5, 500),
            'compare_at_price' => null,
            'cost_price' => null,
            'has_variations' => false,
            'track_stock' => false,
            'status' => true,
        ];
    }

    /**
     * Every product needs at least one variation, matching what CreateProduct guarantees.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Product $product): void {
            if (! $product->variations()->exists()) {
                ProductVariation::factory()->for($product)->create([
                    'name' => Product::DEFAULT_VARIATION_NAME,
                ]);
            }
        });
    }

    public function tracked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'track_stock' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => false,
        ]);
    }
}
