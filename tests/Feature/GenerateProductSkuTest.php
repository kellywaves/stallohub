<?php

declare(strict_types=1);

use App\Actions\GenerateProductSku;
use App\Models\Business;
use App\Models\Product;
use Illuminate\Support\Str;

test('the sku is built from the product and option names', function (string $productName, ?string $optionName, string $expected): void {
    Str::createRandomStringsUsingSequence(['ab23']);

    $sku = app(GenerateProductSku::class)->handle(Business::factory()->create()->id, $productName, $optionName);

    expect($sku)->toBe($expected);
})->with([
    'initials of a several-word name' => ['Kente print shirt', 'Large', 'KPS-LAR-AB23'],
    'only the first three words' => ['Hand woven kente print shirt', null, 'HWK-AB23'],
    'first letters of a one-word name' => ['Sandals', null, 'SAN-AB23'],
    'accents and symbols dropped' => ['Café & crème', 'Extra-large', 'CC-EXT-AB23'],
    'a name with no letters falls back' => ['!!!', '???', 'ITEM-AB23'],
]);

test('a suffix holding a confusable character is redrawn', function (string $confusable): void {
    Str::createRandomStringsUsingSequence([$confusable, 'ab23']);

    expect(app(GenerateProductSku::class)->handle(Business::factory()->create()->id, 'Sandals'))->toBe('SAN-AB23');
})->with(['zero' => 'ab0c', 'letter o' => 'abOc', 'one' => 'ab1c', 'letter i' => 'abic', 'letter l' => 'ablc']);

test('a sku already used in the business draws a new suffix, ignoring case', function (): void {
    $business = Business::factory()->create();
    Product::factory()->for($business)->create()->variations()->sole()->update(['sku' => 'san-ab23']);
    Str::createRandomStringsUsingSequence(['ab23', 'cd34']);

    expect(app(GenerateProductSku::class)->handle($business->id, 'Sandals'))->toBe('SAN-CD34');
});

test('a sku used by another business does not clash', function (): void {
    Product::factory()->create()->variations()->sole()->update(['sku' => 'SAN-AB23']);
    Str::createRandomStringsUsingSequence(['ab23']);

    expect(app(GenerateProductSku::class)->handle(Business::factory()->create()->id, 'Sandals'))->toBe('SAN-AB23');
});
