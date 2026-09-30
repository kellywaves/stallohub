<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariation;

/**
 * What a customer sees in the business's mini store: products and options on sale today, grouped
 * by category. Exact stock counts and costs stay private; an option is only marked sold out.
 */
final readonly class ListStorefrontProducts
{
    /**
     * @return array{
     *     categories: list<array{id: string, name: string}>,
     *     products: list<array{id: string, category_id: string|null, name: string, description: string|null, price: string, compare_at_price: string|null, has_variations: bool, cover_url: string|null, in_stock: bool, variations: list<array{id: string, name: string, price: string, in_stock: bool}>}>
     * }
     */
    public function handle(Business $business): array
    {
        $products = $business->products()
            ->active()
            ->with([
                'variations' => fn ($query) => $query->where('status', true)->orderBy('created_at'),
                'media',
            ])
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $product): bool => $product->variations->isNotEmpty())
            ->map(function (Product $product): array {
                $variations = $product->variations
                    ->map(fn (ProductVariation $variation): array => [
                        'id' => $variation->id,
                        'name' => $variation->name,
                        'price' => $variation->price ?? $product->price,
                        'in_stock' => ! $product->track_stock || $variation->stock_quantity > 0,
                    ])
                    ->values()
                    ->all();

                return [
                    'id' => $product->id,
                    'category_id' => $product->category_id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'price' => $product->price,
                    'compare_at_price' => $product->compare_at_price,
                    'has_variations' => $product->has_variations,
                    'cover_url' => $product->coverUrl('thumb'),
                    'in_stock' => collect($variations)->contains('in_stock', true),
                    'variations' => $variations,
                ];
            })
            ->values();

        $categoryIds = $products->pluck('category_id')->filter()->unique()->all();

        $categories = Category::query()
            ->where('business_id', $business->id)
            ->whereKey($categoryIds)
            ->active()
            ->ordered()
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => ['id' => $category->id, 'name' => $category->name])
            ->values()
            ->all();

        return [
            'categories' => $categories,
            'products' => $products->all(),
        ];
    }
}
