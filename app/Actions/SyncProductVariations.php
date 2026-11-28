<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\InventoryTransactionType;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;

/**
 * Makes the product's variations match the submitted list: updates listed ones, creates new ones
 * (recording any opening stock in the ledger) and deletes unlisted ones. A blank SKU is generated.
 * Callers validate that variations with stock history are never dropped.
 */
final readonly class SyncProductVariations
{
    public function __construct(
        private RecordInventoryTransaction $recordTransaction,
        private GenerateProductSku $generateSku,
    ) {
        //
    }

    /**
     * @param  list<array{id?: string|null, name: string, sku?: string|null, price?: string|null, cost_price?: string|null, status?: bool, opening_stock?: int|null}>  $variations
     */
    public function handle(Product $product, array $variations, ?User $actingUser = null): void
    {
        $keptIds = [];

        foreach ($variations as $data) {
            $name = $product->has_variations ? $data['name'] : Product::DEFAULT_VARIATION_NAME;
            $attributes = [
                'name' => $name,
                'sku' => ($data['sku'] ?? null) ?: $this->generateSku->handle(
                    $product->business_id,
                    $product->name,
                    $product->has_variations ? $name : null,
                ),
                'price' => $product->has_variations ? ($data['price'] ?? null) : null,
                'cost_price' => $data['cost_price'] ?? null,
                'status' => $data['status'] ?? true,
            ];

            $variation = isset($data['id'])
                ? $product->variations()->findOrFail($data['id'])
                : null;

            if ($variation instanceof ProductVariation) {
                $variation->update($attributes);
            } else {
                $variation = $product->variations()->create($attributes);
                $this->recordOpeningStock($variation, (int) ($data['opening_stock'] ?? 0), $actingUser);
            }

            $keptIds[] = $variation->id;
        }

        $product->variations()->whereKeyNot($keptIds)->delete();
    }

    private function recordOpeningStock(ProductVariation $variation, int $quantity, ?User $actingUser): void
    {
        if ($quantity > 0) {
            $this->recordTransaction->handle($variation, InventoryTransactionType::Adjustment, $quantity, __('Opening stock'), $actingUser);
        }
    }
}
