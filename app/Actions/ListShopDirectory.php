<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Models\Business;

/**
 * The shops customers can discover on the map: active businesses with a known location and at
 * least one product on sale, so a pin never leads to an empty store. Only public details are
 * returned; contact and payout details stay private.
 */
final readonly class ListShopDirectory
{
    /**
     * @return list<array{slug: string, name: string, type: string|null, type_label: string|null, description: string|null, city: string|null, latitude: float, longitude: float, logo_url: string|null, cover_url: string|null, store_url: string}>
     */
    public function handle(): array
    {
        return Business::query()
            ->where('status', BusinessStatus::Active)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereHas('products', fn ($products) => $products
                ->active()
                ->whereHas('variations', fn ($variations) => $variations->where('status', true)))
            ->with('media')
            ->orderBy('name')
            ->get()
            ->map(fn (Business $business): array => [
                'slug' => $business->slug,
                'name' => $business->name,
                'type' => $business->type?->value,
                'type_label' => $business->type?->label(),
                'description' => $business->description,
                'city' => $business->city,
                'latitude' => (float) $business->latitude,
                'longitude' => (float) $business->longitude,
                'logo_url' => $business->logoUrl('thumb') ?: null,
                'cover_url' => $business->coverUrl('banner') ?: null,
                'store_url' => route('storefront.show', $business),
            ])
            ->values()
            ->all();
    }
}
