<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Models\Business;
use App\Models\ProductVariation;
use Illuminate\Validation\ValidationException;

/**
 * Turns submitted item rows into order lines: the same variation listed twice becomes one line,
 * each variation must belong to the business and be on sale, and today's price is looked up.
 */
final readonly class ResolveOrderLines
{
    use CalculatesMoney;

    /**
     * @param  list<array{product_variation_id: string, quantity: int}>  $items
     * @param  list<string>  $alreadyOrderedVariationIds  Lines an order already has may stay even if the product was since taken off sale.
     * @return list<array{index: int, variation: ProductVariation, quantity: int, unit_minor: int}>
     *
     * @throws ValidationException when a variation is unknown or not on sale.
     */
    public function handle(Business $business, array $items, array $alreadyOrderedVariationIds = []): array
    {
        $quantities = [];

        foreach ($items as $item) {
            $quantities[$item['product_variation_id']] = ($quantities[$item['product_variation_id']] ?? 0) + (int) $item['quantity'];
        }

        $variations = ProductVariation::query()
            ->with(['product' => fn ($query) => $query->withTrashed()])
            ->whereKey(array_keys($quantities))
            ->whereHas('product', fn ($query) => $query->withTrashed()->where('business_id', $business->id))
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach (array_keys($quantities) as $index => $variationId) {
            $variation = $variations->get($variationId);
            $isOnSale = $variation !== null && $variation->status && $variation->product->status && ! $variation->product->trashed();

            if ($variation === null || (! $isOnSale && ! in_array($variationId, $alreadyOrderedVariationIds, true))) {
                throw ValidationException::withMessages(["items.{$index}.product_variation_id" => __('This product is not available.')]);
            }

            $lines[] = [
                'index' => $index,
                'variation' => $variation,
                'quantity' => $quantities[$variationId],
                'unit_minor' => self::toMinor($variation->effectivePrice()),
            ];
        }

        return $lines;
    }
}
