<?php

declare(strict_types=1);

use App\Models\Product;

test('the backfill command generates skus for blank variations and keeps typed ones', function (): void {
    $missing = Product::factory()->create(['name' => 'Kente Shirt'])->variations()->sole();
    $missing->update(['sku' => null]);
    $empty = Product::factory()->create(['name' => 'Sandals'])->variations()->sole();
    $empty->update(['sku' => '']);
    $typed = Product::factory()->create()->variations()->sole();
    $typed->update(['sku' => 'MY-OWN']);

    $this->artisan('products:backfill-skus')->expectsOutputToContain('Generated 2 SKUs.')->assertSuccessful();

    expect($missing->refresh()->sku)->toMatch('/^KS-[2-9A-HJKMNP-Z]{4}$/')
        ->and($empty->refresh()->sku)->toMatch('/^SAN-[2-9A-HJKMNP-Z]{4}$/')
        ->and($typed->refresh()->sku)->toBe('MY-OWN');
});
