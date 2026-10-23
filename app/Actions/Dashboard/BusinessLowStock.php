<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Models\Business;
use App\Models\ProductVariation;

final readonly class BusinessLowStock
{
    public const int LOW_STOCK_THRESHOLD = 5;

    /**
     * @return list<array{
     *     id: string,
     *     product_id: string,
     *     product_name: string,
     *     variation_name: string,
     *     sku: string|null,
     *     stock_quantity: int,
     *     price: string|null,
     * }>
     */
    public function handle(Business $business, bool $includeAmounts = true): array
    {
        return ProductVariation::query()
            ->where('status', true)
            ->where('stock_quantity', '<=', self::LOW_STOCK_THRESHOLD)
            ->whereHas('product', function ($query) use ($business): void {
                $query->where('business_id', $business->id)
                    ->where('status', true)
                    ->where('track_stock', true);
            })
            ->with('product:id,name,price')
            ->orderBy('stock_quantity')
            ->limit(8)
            ->get()
            ->map(fn (ProductVariation $variation): array => [
                'id' => $variation->id,
                'product_id' => $variation->product_id,
                'product_name' => $variation->product->name,
                'variation_name' => $variation->name,
                'sku' => $variation->sku,
                'stock_quantity' => $variation->stock_quantity,
                'price' => $includeAmounts ? ($variation->price ?? $variation->product->price) : null,
            ])
            ->values()
            ->all();
    }
}
