<?php

declare(strict_types=1);

use App\Enums\BusinessType;
use App\Models\Business;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * An active business with a location and a product on sale: the kind that shows on the map.
 */
function mappedShop(array $attributes = []): Business
{
    $business = Business::factory()->create([
        'latitude' => 5.5563,
        'longitude' => -0.1823,
        'city' => 'Accra',
        'type' => BusinessType::Fashion,
        ...$attributes,
    ]);
    Product::factory()->for($business)->create();

    return $business;
}

test('the shop map lists active businesses with a location and products, linking to their store', function (): void {
    $shop = mappedShop(['name' => 'Kofi Threads', 'description' => 'Handmade shirts']);

    $this->get(route('shops.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('public/shops')
            ->has('shops', 1)
            ->where('shops.0.name', 'Kofi Threads')
            ->where('shops.0.slug', $shop->slug)
            ->where('shops.0.type', 'fashion')
            ->where('shops.0.type_label', BusinessType::Fashion->label())
            ->where('shops.0.city', 'Accra')
            ->where('shops.0.latitude', 5.5563)
            ->where('shops.0.longitude', -0.1823)
            ->where('shops.0.store_url', route('storefront.show', $shop))
            ->missing('shops.0.email')
            ->missing('shops.0.phone')
            ->missing('shops.0.id')
            ->missing('shops.0.payout_account_number')
            ->has('types', count(BusinessType::cases())));
});

test('shops that cannot take orders or cannot be placed are left off the map', function (): void {
    $listed = mappedShop(['name' => 'Listed']);

    mappedShop(['name' => 'Pending'])->forceFill(['status' => 'pending'])->save();
    mappedShop(['name' => 'Suspended'])->forceFill(['status' => 'suspended'])->save();
    mappedShop(['name' => 'No location', 'latitude' => null, 'longitude' => null]);
    mappedShop(['name' => 'Closed'])->delete();
    Business::factory()->create(['name' => 'No products', 'latitude' => 5.6, 'longitude' => -0.2]);

    $allInactive = Business::factory()->create(['name' => 'Nothing on sale', 'latitude' => 5.6, 'longitude' => -0.2]);
    Product::factory()->for($allInactive)->inactive()->create();

    $noActiveOption = Business::factory()->create(['name' => 'Options off sale', 'latitude' => 5.6, 'longitude' => -0.2]);
    Product::factory()->for($noActiveOption)->create()->variations()->update(['status' => false]);

    $this->get(route('shops.index'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('shops', 1)
            ->where('shops.0.slug', $listed->slug));
});
