<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\Product;
use App\Models\ProductVariation;

/**
 * The products and options a merchant can put on an order, with today's prices and stock.
 */
final readonly class ListOrderableProducts
{
    /**
     * @param  list<string>  $includeVariationIds  Options already on an order stay listed even if taken off sale since.
     * @return list<array{id: string, name: string, has_variations: bool, track_stock: bool, cover_url: string|null, variations: list<array{id: string, name: string, price: string, stock_quantity: int}>}>
     */
    public function handle(Business $business, array $includeVariationIds = []): array
    {
        $isListed = fn (ProductVariation $variation, Product $product): bool => ($variation->status && $product->status && ! $product->trashed())
            || in_array($variation->id, $includeVariationIds, true);

        return $business->products()
            ->withTrashed()
            ->where(fn ($query) => $query->active()->orWhereHas('variations', fn ($variations) => $variations->whereKey($includeVariationIds)))
            ->with(['variations', 'media'])
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'has_variations' => $product->has_variations,
                'track_stock' => $product->track_stock,
                'cover_url' => $product->coverUrl('thumb'),
                'variations' => $product->variations
                    ->filter(fn (ProductVariation $variation): bool => $isListed($variation, $product))
                    ->map(fn (ProductVariation $variation): array => [
                        'id' => $variation->id,
                        'name' => $variation->name,
                        'price' => $variation->price ?? $product->price,
                        'stock_quantity' => $variation->stock_quantity,
                    ])
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $product): bool => $product['variations'] !== [])
            ->values()
            ->all();
    }
}
