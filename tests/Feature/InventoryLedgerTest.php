<?php

declare(strict_types=1);

use App\Actions\RecordInventoryTransaction;
use App\Enums\InventoryTransactionType;
use App\Exceptions\InsufficientStockException;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\User;

function defaultVariation(Product $product): App\Models\ProductVariation
{
    return $product->variations()->sole();
}

test('stock always equals the sum of the ledger', function (): void {
    $product = Product::factory()->tracked()->create();
    $variation = defaultVariation($product);
    $record = app(RecordInventoryTransaction::class);

    $record->handle($variation, InventoryTransactionType::Purchase, 20);
    $record->handle($variation, InventoryTransactionType::Sale, -3);
    $record->handle($variation, InventoryTransactionType::Reservation, -2);
    $record->handle($variation, InventoryTransactionType::Release, 2);
    $record->handle($variation, InventoryTransactionType::Return, 1);
    $record->handle($variation, InventoryTransactionType::Adjustment, -4);

    expect($variation->refresh()->stock_quantity)->toBe(14)
        ->and((int) InventoryTransaction::query()->where('product_variation_id', $variation->id)->sum('quantity'))->toBe(14)
        ->and(InventoryTransaction::query()->count())->toBe(6);
});

test('each entry records who, why and against which business and product', function (): void {
    $product = Product::factory()->create();
    $variation = defaultVariation($product);
    $user = User::factory()->create();

    $transaction = app(RecordInventoryTransaction::class)
        ->handle($variation, InventoryTransactionType::Purchase, 5, 'Delivery from supplier', $user);

    expect($transaction->business_id)->toBe($product->business_id)
        ->and($transaction->product_id)->toBe($product->id)
        ->and($transaction->type)->toBe(InventoryTransactionType::Purchase)
        ->and($transaction->notes)->toBe('Delivery from supplier')
        ->and($transaction->created_by)->toBe($user->id);
});

test('the quantity sign must match the transaction type', function (InventoryTransactionType $type, int $quantity): void {
    $variation = defaultVariation(Product::factory()->create());

    expect(fn () => app(RecordInventoryTransaction::class)->handle($variation, $type, $quantity))
        ->toThrow(InvalidArgumentException::class);

    expect(InventoryTransaction::query()->exists())->toBeFalse();
})->with([
    'purchase removing' => [InventoryTransactionType::Purchase, -1],
    'return removing' => [InventoryTransactionType::Return, -1],
    'release removing' => [InventoryTransactionType::Release, -1],
    'sale adding' => [InventoryTransactionType::Sale, 1],
    'reservation adding' => [InventoryTransactionType::Reservation, 1],
    'zero adjustment' => [InventoryTransactionType::Adjustment, 0],
]);

test('tracked stock cannot go below zero', function (): void {
    $variation = defaultVariation(Product::factory()->tracked()->create());
    $record = app(RecordInventoryTransaction::class);
    $record->handle($variation, InventoryTransactionType::Purchase, 2);

    expect(fn () => $record->handle($variation, InventoryTransactionType::Sale, -3))
        ->toThrow(InsufficientStockException::class, 'Only 2');

    expect($variation->refresh()->stock_quantity)->toBe(2)
        ->and(InventoryTransaction::query()->count())->toBe(1);
});

test('untracked stock may go below zero', function (): void {
    $variation = defaultVariation(Product::factory()->create(['track_stock' => false]));

    app(RecordInventoryTransaction::class)->handle($variation, InventoryTransactionType::Sale, -3);

    expect($variation->refresh()->stock_quantity)->toBe(-3);
});
