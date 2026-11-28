<?php

declare(strict_types=1);

use App\Actions\RecordInventoryTransaction;
use App\Enums\InventoryTransactionType;
use App\Models\Business;
use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    Storage::fake('public');

    $this->business = Business::factory()->create();
    $this->category = Category::factory()->for($this->business)->create(['name' => 'Shirts']);
    $this->owner = productMember($this->business, Role::BUSINESS_OWNER);
});

function productMember(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function productPayload(Category $category, array $overrides = []): array
{
    return [
        'category_id' => $category->id,
        'name' => 'Kente Shirt',
        'description' => 'Hand woven',
        'price' => '150.00',
        'compare_at_price' => '180.00',
        'has_variations' => '0',
        'track_stock' => '1',
        'status' => '1',
        'variations' => [
            ['name' => 'Default', 'sku' => 'KS-1', 'opening_stock' => '10'],
        ],
        ...$overrides,
    ];
}

test('an owner creates a simple product with one variation, opening stock and images', function (): void {
    $response = $this->actingAs($this->owner)->post(route('products.store'), productPayload($this->category, [
        'images' => [UploadedFile::fake()->image('front.jpg'), UploadedFile::fake()->image('back.jpg')],
    ]));

    $product = Product::query()->sole();
    $variation = $product->variations()->sole();

    $response->assertRedirect(route('products.edit', $product));

    expect($product->business_id)->toBe($this->business->id)
        ->and($product->slug)->toBe('kente-shirt')
        ->and($product->price)->toBe('150.00')
        ->and($product->compare_at_price)->toBe('180.00')
        ->and($variation->name)->toBe(Product::DEFAULT_VARIATION_NAME)
        ->and($variation->sku)->toBe('KS-1')
        ->and($variation->stock_quantity)->toBe(10)
        ->and($product->getMedia(Product::IMAGES_COLLECTION))->toHaveCount(2)
        ->and($product->coverUrl())->toContain('front');

    $opening = InventoryTransaction::query()->sole();

    expect($opening->type)->toBe(InventoryTransactionType::Adjustment)
        ->and($opening->quantity)->toBe(10)
        ->and($opening->notes)->toBe('Opening stock')
        ->and($opening->created_by)->toBe($this->owner->id);
});

test('a product with options creates one variation per option', function (): void {
    $this->actingAs($this->owner)->post(route('products.store'), productPayload($this->category, [
        'has_variations' => '1',
        'variations' => [
            ['name' => 'Small', 'sku' => 'KS-S', 'opening_stock' => '3'],
            ['name' => 'Large', 'sku' => 'KS-L', 'price' => '170.00'],
        ],
    ]))->assertSessionHasNoErrors();

    $variations = Product::query()->sole()->variations;

    expect($variations->pluck('name')->all())->toBe(['Small', 'Large'])
        ->and($variations[0]->stock_quantity)->toBe(3)
        ->and($variations[0]->effectivePrice())->toBe('150.00')
        ->and($variations[1]->effectivePrice())->toBe('170.00');
});

test('options saved without a sku get one generated, and a typed sku is kept', function (): void {
    $this->actingAs($this->owner)->post(route('products.store'), productPayload($this->category, [
        'has_variations' => '1',
        'variations' => [
            ['name' => 'Small', 'sku' => ''],
            ['name' => 'Large', 'sku' => 'MY-OWN'],
        ],
    ]))->assertSessionHasNoErrors();

    $variations = Product::query()->sole()->variations;

    expect($variations[0]->sku)->toMatch('/^KS-SMA-[A-Z0-9]{4}$/')
        ->and($variations[1]->sku)->toBe('MY-OWN');
});

test('a product without options cannot carry several variations', function (): void {
    $this->actingAs($this->owner)->post(route('products.store'), productPayload($this->category, [
        'variations' => [['name' => 'A'], ['name' => 'B']],
    ]))->assertSessionHasErrors('variations');
});

test('product input is validated', function (array $overrides, string $field): void {
    $this->actingAs($this->owner)
        ->post(route('products.store'), productPayload($this->category, $overrides))
        ->assertSessionHasErrors($field);

    expect(Product::query()->exists())->toBeFalse();
})->with([
    'missing price' => [['price' => ''], 'price'],
    'three decimals' => [['price' => '1.999'], 'price'],
    'compare-at not above price' => [['compare_at_price' => '100'], 'compare_at_price'],
    'no variations' => [['variations' => []], 'variations'],
    'duplicate option names' => [['has_variations' => '1', 'variations' => [['name' => 'M'], ['name' => 'm']]], 'variations.0.name'],
    'option without a name' => [['has_variations' => '1', 'variations' => [['name' => '']]], 'variations.0.name'],
    'negative opening stock' => [['variations' => [['name' => 'Default', 'opening_stock' => '-1']]], 'variations.0.opening_stock'],
    'too many images' => [['images' => array_fill(0, 6, UploadedFile::fake()->image('x.jpg'))], 'images'],
]);

test('the category must belong to the current business', function (): void {
    $foreignCategory = Category::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('products.store'), productPayload($foreignCategory))
        ->assertSessionHasErrors('category_id');
});

test('a SKU is unique across the business but may repeat in another business', function (): void {
    $existing = Product::factory()->for($this->business)->create(['category_id' => $this->category->id]);
    $existing->variations()->sole()->update(['sku' => 'KS-1']);

    $this->actingAs($this->owner)
        ->post(route('products.store'), productPayload($this->category, ['variations' => [['name' => 'Default', 'sku' => 'ks-1']]]))
        ->assertSessionHasErrors(['variations.0.sku' => 'The SKU KS-1 is already used by another product.']);

    $otherBusiness = Business::factory()->create();
    $otherOwner = productMember($otherBusiness, Role::BUSINESS_OWNER);
    $otherCategory = Category::factory()->for($otherBusiness)->create();

    $this->actingAs($otherOwner)
        ->post(route('products.store'), productPayload($otherCategory, ['variations' => [['name' => 'Default', 'sku' => 'KS-1']]]))
        ->assertSessionHasNoErrors();
});

test('updating keeps, edits, adds and removes variations', function (): void {
    $product = Product::factory()->for($this->business)->create(['category_id' => $this->category->id, 'has_variations' => true]);
    $kept = $product->variations()->sole();
    $kept->update(['name' => 'Small']);
    $dropped = $product->variations()->create(['name' => 'Medium']);

    $this->actingAs($this->owner)->put(route('products.update', $product), productPayload($this->category, [
        'has_variations' => '1',
        'variations' => [
            ['id' => $kept->id, 'name' => 'S', 'sku' => 'S-1'],
            ['name' => 'XL', 'opening_stock' => '4'],
        ],
    ]))->assertSessionHasNoErrors();

    $variations = $product->refresh()->variations;

    expect($variations->pluck('name')->all())->toBe(['S', 'XL'])
        ->and($variations[0]->id)->toBe($kept->id)
        ->and($variations[1]->stock_quantity)->toBe(4)
        ->and($dropped->fresh())->toBeNull()
        ->and($product->slug)->toBe(Product::query()->find($product->id)->slug);
});

test('a variation with stock history cannot be removed', function (): void {
    $product = Product::factory()->for($this->business)->create(['category_id' => $this->category->id, 'has_variations' => true]);
    $withHistory = $product->variations()->sole();
    app(RecordInventoryTransaction::class)->handle($withHistory, InventoryTransactionType::Purchase, 5);

    $this->actingAs($this->owner)->put(route('products.update', $product), productPayload($this->category, [
        'has_variations' => '1',
        'variations' => [['name' => 'Replacement']],
    ]))->assertSessionHasErrors('variations');

    expect($withHistory->fresh())->not->toBeNull();
});

test('a variation id from another product is rejected', function (): void {
    $product = Product::factory()->for($this->business)->create(['category_id' => $this->category->id]);
    $otherVariation = Product::factory()->for($this->business)->create(['category_id' => $this->category->id])->variations()->sole();

    $this->actingAs($this->owner)->put(route('products.update', $product), productPayload($this->category, [
        'variations' => [['id' => $otherVariation->id, 'name' => 'Default']],
    ]))->assertSessionHasErrors('variations.0.id');
});

test('images can be removed, added and a new cover chosen', function (): void {
    $product = Product::factory()->for($this->business)->create(['category_id' => $this->category->id]);
    $first = $product->addMedia(UploadedFile::fake()->image('first.jpg'))->toMediaCollection(Product::IMAGES_COLLECTION);
    $second = $product->addMedia(UploadedFile::fake()->image('second.jpg'))->toMediaCollection(Product::IMAGES_COLLECTION);
    $third = $product->addMedia(UploadedFile::fake()->image('third.jpg'))->toMediaCollection(Product::IMAGES_COLLECTION);

    $this->actingAs($this->owner)->put(route('products.update', $product), productPayload($this->category, [
        'variations' => [['id' => $product->variations()->sole()->id, 'name' => 'Default']],
        'remove_images' => [$first->uuid],
        'cover_image' => $third->uuid,
        'images' => [UploadedFile::fake()->image('fourth.jpg')],
    ]))->assertSessionHasNoErrors();

    expect($product->refresh()->getMedia(Product::IMAGES_COLLECTION)->pluck('file_name')->all())
        ->toBe(['third.jpg', 'second.jpg', 'fourth.jpg']);
});

test('the gallery is capped at five images including existing ones', function (): void {
    $product = Product::factory()->for($this->business)->create(['category_id' => $this->category->id]);

    foreach (range(1, 4) as $number) {
        $product->addMedia(UploadedFile::fake()->image("{$number}.jpg"))->toMediaCollection(Product::IMAGES_COLLECTION);
    }

    $this->actingAs($this->owner)->put(route('products.update', $product), productPayload($this->category, [
        'variations' => [['id' => $product->variations()->sole()->id, 'name' => 'Default']],
        'images' => [UploadedFile::fake()->image('5.jpg'), UploadedFile::fake()->image('6.jpg')],
    ]))->assertSessionHasErrors('images');
});

test('recording stock movements goes through the ledger', function (): void {
    $product = Product::factory()->tracked()->for($this->business)->create(['category_id' => $this->category->id]);
    $variation = $product->variations()->sole();

    $this->actingAs($this->owner)->post(route('products.stock.store', $product), [
        'product_variation_id' => $variation->id,
        'type' => 'purchase',
        'quantity' => '12',
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->owner)->post(route('products.stock.store', $product), [
        'product_variation_id' => $variation->id,
        'type' => 'adjustment',
        'direction' => 'remove',
        'quantity' => '2',
        'notes' => 'Damaged in storage',
    ])->assertSessionHasNoErrors();

    expect($variation->refresh()->stock_quantity)->toBe(10)
        ->and(InventoryTransaction::query()->pluck('quantity')->sort()->values()->all())->toBe([-2, 12]);
});

test('stock movements are validated', function (array $payload, string $field): void {
    $product = Product::factory()->tracked()->for($this->business)->create(['category_id' => $this->category->id]);

    $this->actingAs($this->owner)->post(route('products.stock.store', $product), [
        'product_variation_id' => $product->variations()->sole()->id,
        'quantity' => '1',
        ...$payload,
    ])->assertSessionHasErrors($field);

    expect(InventoryTransaction::query()->exists())->toBeFalse();
})->with([
    'sales come from orders' => [['type' => 'sale'], 'type'],
    'adjustment without a reason' => [['type' => 'adjustment', 'direction' => 'add'], 'notes'],
    'adjustment without a direction' => [['type' => 'adjustment', 'notes' => 'Recount'], 'direction'],
    'more than in stock' => [['type' => 'adjustment', 'direction' => 'remove', 'notes' => 'Lost'], 'quantity'],
    'zero quantity' => [['type' => 'purchase', 'quantity' => '0'], 'quantity'],
]);

test('a variation from another product cannot receive stock through this product', function (): void {
    $product = Product::factory()->for($this->business)->create(['category_id' => $this->category->id]);
    $otherVariation = Product::factory()->for($this->business)->create(['category_id' => $this->category->id])->variations()->sole();

    $this->actingAs($this->owner)->post(route('products.stock.store', $product), [
        'product_variation_id' => $otherVariation->id,
        'type' => 'purchase',
        'quantity' => '5',
    ])->assertSessionHasErrors('product_variation_id');
});

test('staff can view products but not change them', function (): void {
    $staff = productMember($this->business, Role::STAFF);
    $product = Product::factory()->for($this->business)->create(['category_id' => $this->category->id]);

    $this->actingAs($staff)->get(route('products.index'))
        ->assertInertia(fn (Assert $page): Assert => $page->component('products/index')->has('products.data', 1));
    $this->actingAs($staff)->get(route('products.create'))->assertForbidden();
    $this->actingAs($staff)->post(route('products.store'), productPayload($this->category))->assertForbidden();
    $this->actingAs($staff)->put(route('products.update', $product), productPayload($this->category))->assertForbidden();
    $this->actingAs($staff)->delete(route('products.destroy', $product))->assertForbidden();
    $this->actingAs($staff)->post(route('products.stock.store', $product), ['type' => 'purchase', 'quantity' => '1'])->assertForbidden();
});

test('another business product answers 404', function (): void {
    $foreign = Product::factory()->create();

    $this->actingAs($this->owner)->get(route('products.edit', $foreign))->assertNotFound();
    $this->actingAs($this->owner)->put(route('products.update', $foreign), productPayload($this->category))->assertNotFound();
    $this->actingAs($this->owner)->delete(route('products.destroy', $foreign))->assertNotFound();
    $this->actingAs($this->owner)->post(route('products.stock.store', $foreign), ['type' => 'purchase', 'quantity' => '1'])->assertNotFound();

    expect($foreign->fresh()->trashed())->toBeFalse();
});

test('the product list only shows this business and can filter by category', function (): void {
    $otherCategory = Category::factory()->for($this->business)->create(['name' => 'Shoes']);
    Product::factory()->for($this->business)->create(['category_id' => $this->category->id, 'name' => 'Shirt']);
    Product::factory()->for($this->business)->create(['category_id' => $otherCategory->id, 'name' => 'Sneaker']);
    Product::factory()->create(['name' => 'Foreign']);

    $this->actingAs($this->owner)->get(route('products.index'))
        ->assertInertia(fn (Assert $page): Assert => $page->has('products.data', 2)->has('categories', 2));

    $this->actingAs($this->owner)->get(route('products.index', ['category' => $otherCategory->id]))
        ->assertInertia(fn (Assert $page): Assert => $page->has('products.data', 1)->where('products.data.0.name', 'Sneaker'));
});

test('the edit page shows variations, images and stock history', function (): void {
    $product = Product::factory()->tracked()->for($this->business)->create(['category_id' => $this->category->id]);
    app(RecordInventoryTransaction::class)->handle($product->variations()->sole(), InventoryTransactionType::Purchase, 7, 'Supplier', $this->owner);

    $this->actingAs($this->owner)->get(route('products.edit', $product))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('products/form')
            ->where('product.variations.0.stock_quantity', 7)
            ->where('product.variations.0.has_history', true)
            ->where('history.0.quantity', 7)
            ->where('history.0.by', $this->owner->name)
            ->has('stockTypes', 3));
});

test('an owner deletes a product and its stock history is kept', function (): void {
    $product = Product::factory()->for($this->business)->create(['category_id' => $this->category->id]);
    app(RecordInventoryTransaction::class)->handle($product->variations()->sole(), InventoryTransactionType::Purchase, 3);

    $this->actingAs($this->owner)->delete(route('products.destroy', $product))->assertRedirect(route('products.index'));

    $this->assertSoftDeleted($product);
    expect(InventoryTransaction::query()->count())->toBe(1);
});

test('a category with products cannot be deleted', function (): void {
    Product::factory()->for($this->business)->create(['category_id' => $this->category->id]);

    $this->actingAs($this->owner)
        ->delete(route('categories.destroy', $this->category))
        ->assertSessionHasErrors(['category' => 'Move or delete the product in "Shirts" first.']);

    expect($this->category->fresh()->trashed())->toBeFalse();
});

test('the product form shows what the vendor receives from an online sale', function (): void {
    configurePaystack();
    config(['services.payouts.commission_percent' => 5, 'services.paystack.fee_percent' => 1.95, 'services.paystack.transfer_fee' => '1.00']);

    $this->actingAs($this->owner)->get(route('products.create'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('payoutRates.commission_percent', 5)
            ->where('payoutRates.fee_percent', 1.95)
            ->where('payoutRates.transfer_fee', '1.00'));
});

test('the product form shows no payout breakdown while online payments are off', function (): void {
    $this->actingAs($this->owner)->get(route('products.create'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('payoutRates', null));
});
