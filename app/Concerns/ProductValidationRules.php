<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

/**
 * Shared by the store and update product requests. Everything is scoped to the current business.
 */
trait ProductValidationRules
{
    /**
     * @return array<string, mixed>
     */
    public function productAttributes(): array
    {
        return [
            'category_id' => $this->input('category_id'),
            'name' => $this->string('name')->trim()->toString(),
            'description' => $this->input('description'),
            'price' => $this->input('price'),
            'compare_at_price' => $this->input('compare_at_price') ?: null,
            'cost_price' => $this->input('cost_price') ?: null,
            'has_variations' => $this->boolean('has_variations'),
            'track_stock' => $this->boolean('track_stock'),
            'status' => $this->boolean('status', true),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productVariations(): array
    {
        return collect((array) $this->validated('variations'))
            ->map(fn (array $variation): array => [
                'id' => $variation['id'] ?? null,
                'name' => $variation['name'] ?? null,
                'sku' => ($variation['sku'] ?? null) ?: null,
                'price' => ($variation['price'] ?? null) ?: null,
                'cost_price' => ($variation['cost_price'] ?? null) ?: null,
                'status' => filter_var($variation['status'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'opening_stock' => (int) ($variation['opening_stock'] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function productRules(): array
    {
        $money = ['numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'];

        return [
            'category_id' => ['required', 'string', Rule::exists('categories', 'id')
                ->where('business_id', getPermissionsTeamId())
                ->withoutTrashed()],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', ...$money],
            'compare_at_price' => ['nullable', ...$money, 'gt:price'],
            'cost_price' => ['nullable', ...$money],
            'has_variations' => ['boolean'],
            'track_stock' => ['boolean'],
            'status' => ['boolean'],

            'variations' => ['required', 'array', 'min:1', 'max:50'],
            'variations.*.id' => ['nullable', 'string'],
            'variations.*.name' => ['required_if_accepted:has_variations', 'nullable', 'string', 'max:100', 'distinct:ignore_case'],
            'variations.*.sku' => ['nullable', 'string', 'max:64', 'distinct:ignore_case'],
            'variations.*.price' => ['nullable', ...$money],
            'variations.*.cost_price' => ['nullable', ...$money],
            'variations.*.status' => ['boolean'],
            'variations.*.opening_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],

            'images' => ['array', 'max:'.Product::MAX_IMAGES],
            'images.*' => [File::image()->types(['jpeg', 'png', 'webp'])->max('4mb')],
        ];
    }

    /**
     * Cross-field checks that single-field rules cannot express.
     */
    protected function validateVariations(Validator $validator, ?Product $product = null): void
    {
        /** @var list<array<string, mixed>> $variations */
        $variations = array_values((array) $this->input('variations', []));

        if (! $this->boolean('has_variations') && count($variations) > 1) {
            $validator->errors()->add('variations', __('A product without options has exactly one variation.'));
        }

        $submittedIds = collect($variations)->pluck('id')->filter()->values();
        $skus = collect($variations)->pluck('sku')->filter()->map(fn (string $sku): string => mb_strtolower($sku));

        if ($skus->isNotEmpty()) {
            $taken = ProductVariation::query()
                ->whereHas('product', fn (Builder $query): Builder => $query->where('business_id', getPermissionsTeamId()))
                ->whereNotIn('id', $submittedIds)
                ->where(fn (Builder $query): Builder => $query->whereRaw('lower(sku) in ('.implode(',', array_fill(0, $skus->count(), '?')).')', $skus->all()))
                ->pluck('sku');

            foreach ($taken as $sku) {
                $index = $skus->search(mb_strtolower((string) $sku));
                $validator->errors()->add("variations.{$index}.sku", __('The SKU :sku is already used by another product.', ['sku' => $sku]));
            }
        }

        if ($product instanceof Product) {
            $this->validateExistingVariations($validator, $product, $submittedIds->all());
        }
    }

    /**
     * @param  list<string>  $submittedIds
     */
    private function validateExistingVariations(Validator $validator, Product $product, array $submittedIds): void
    {
        $existing = $product->variations()->withCount('inventoryTransactions')->get()->keyBy('id');

        foreach ($submittedIds as $index => $id) {
            if (! $existing->has($id)) {
                $validator->errors()->add("variations.{$index}.id", __('This variation does not belong to the product.'));
            }
        }

        $existing->except($submittedIds)
            ->filter(fn (ProductVariation $variation): bool => $variation->inventory_transactions_count > 0)
            ->each(fn (ProductVariation $variation) => $validator->errors()->add(
                'variations',
                __('":name" has stock history and cannot be removed. Mark it inactive instead.', ['name' => $variation->name]),
            ));
    }
}
