<?php

declare(strict_types=1);

use App\Actions\CreateOrder;
use App\Actions\MarkOrderPaid;
use App\Actions\RecordInventoryTransaction;
use App\Enums\InventoryTransactionType;
use App\Enums\PaymentMethod;
use App\Models\Business;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);

    $this->business = Business::factory()->create();
    $this->owner = User::factory()->create();
    $this->business->members()->attach($this->owner);
    setPermissionsTeamId($this->business->id);
    $this->owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);

    $this->tee = Product::factory()->tracked()->for($this->business)->create(['name' => 'Black Tee', 'price' => '100.00'])->variations()->sole();
    $this->cap = Product::factory()->tracked()->for($this->business)->create(['name' => 'Cap', 'price' => '40.00'])->variations()->sole();

    $record = app(RecordInventoryTransaction::class);
    $record->handle($this->tee, InventoryTransactionType::Purchase, 10);
    $record->handle($this->cap, InventoryTransactionType::Purchase, 5);

    $this->order = app(CreateOrder::class)->handle(
        $this->business,
        ['name' => 'Ama', 'phone' => '0241234567'],
        [['product_variation_id' => $this->tee->id, 'quantity' => 2]],
        [],
        PaymentMethod::MobileMoney,
    );
});

/**
 * @param  array<string, int>  $quantities  variation id => quantity
 */
function editItems(Order $order, array $quantities, array $extra = []): Illuminate\Testing\TestResponse
{
    return test()->put(route('orders.items.update', $order), [
        'items' => collect($quantities)->map(fn (int $quantity, string $id): array => ['product_variation_id' => $id, 'quantity' => $quantity])->values()->all(),
        ...$extra,
    ]);
}

/**
 * @return list<array{0: string, 1: int, 2: string}>
 */
function orderLedger(Order $order): array
{
    return $order->inventoryTransactions()->with('variation.product')->orderBy('created_at')->orderBy('id')->get()
        ->map(fn ($entry): array => [$entry->type->value, $entry->quantity, $entry->variation->product->name])
        ->all();
}

test('raising a quantity holds more stock and lowering it gives stock back', function (): void {
    $this->actingAs($this->owner);

    editItems($this->order, [$this->tee->id => 5])->assertRedirect(route('orders.show', $this->order));
    expect($this->tee->refresh()->stock_quantity)->toBe(5);

    editItems($this->order, [$this->tee->id => 3])->assertRedirect();
    expect($this->tee->refresh()->stock_quantity)->toBe(7)
        ->and($this->order->items()->sole()->quantity)->toBe(3)
        ->and($this->order->refresh()->total)->toBe('300.00')
        ->and(orderLedger($this->order))->toBe([
            ['reservation', -2, 'Black Tee'],
            ['reservation', -3, 'Black Tee'],
            ['release', 2, 'Black Tee'],
        ]);
});

test('items can be added and removed, and stock follows', function (): void {
    $this->actingAs($this->owner);

    editItems($this->order, [$this->cap->id => 2])->assertSessionHasNoErrors();

    $item = $this->order->items()->sole();

    expect($item->product_name)->toBe('Cap')
        ->and($item->unit_price)->toBe('40.00')
        ->and($this->tee->refresh()->stock_quantity)->toBe(10)
        ->and($this->cap->refresh()->stock_quantity)->toBe(3)
        ->and($this->order->refresh()->subtotal)->toBe('80.00');
});

test('items already on the order keep their price; new items take today\'s price', function (): void {
    $this->tee->product->update(['price' => '120.00']);
    $this->cap->product->update(['price' => '45.00']);

    $this->actingAs($this->owner);
    editItems($this->order, [$this->tee->id => 3, $this->cap->id => 1])->assertSessionHasNoErrors();

    $items = $this->order->items()->get()->keyBy('product_variation_id');

    expect($items[$this->tee->id]->unit_price)->toBe('100.00')
        ->and($items[$this->tee->id]->total)->toBe('300.00')
        ->and($items[$this->cap->id]->unit_price)->toBe('45.00')
        ->and($this->order->refresh()->total)->toBe('345.00');
});

test('discount and tax are recalculated with the new items', function (): void {
    $this->actingAs($this->owner);

    editItems($this->order, [$this->tee->id => 1], ['discount' => '10.00', 'tax' => '2.50'])->assertSessionHasNoErrors();

    expect($this->order->refresh()->total)->toBe('92.50');

    editItems($this->order, [$this->tee->id => 1], ['discount' => '150.00'])->assertSessionHasErrors('discount');
});

test('not enough stock rejects the change and leaves the order as it was', function (): void {
    $this->actingAs($this->owner);

    editItems($this->order, [$this->tee->id => 2, $this->cap->id => 6])->assertSessionHasErrors('items.1.quantity');

    expect($this->order->items()->sole()->quantity)->toBe(2)
        ->and($this->cap->refresh()->stock_quantity)->toBe(5)
        ->and($this->tee->refresh()->stock_quantity)->toBe(8);
});

test('the stock the order already holds counts as available to it', function (): void {
    $this->actingAs($this->owner);

    editItems($this->order, [$this->tee->id => 10])->assertSessionHasNoErrors();

    expect($this->tee->refresh()->stock_quantity)->toBe(0);
});

test('a product taken off sale may stay on the order but not be added', function (): void {
    $this->tee->product->update(['status' => false]);
    $this->cap->product->update(['status' => false]);

    $this->actingAs($this->owner);

    editItems($this->order, [$this->tee->id => 1])->assertSessionHasNoErrors();
    editItems($this->order, [$this->tee->id => 1, $this->cap->id => 1])->assertSessionHasErrors('items.1.product_variation_id');
});

test('products of another business cannot be added', function (): void {
    $foreign = Product::factory()->create()->variations()->sole();

    $this->actingAs($this->owner);

    editItems($this->order, [$foreign->id => 1])->assertSessionHasErrors('items.0.product_variation_id');
});

test('paid and closed orders cannot be changed', function (): void {
    app(MarkOrderPaid::class)->handle($this->order);

    $this->actingAs($this->owner)
        ->from(route('orders.show', $this->order))
        ->put(route('orders.items.update', $this->order), ['items' => [['product_variation_id' => $this->tee->id, 'quantity' => 5]]])
        ->assertRedirect(route('orders.show', $this->order));

    expect($this->order->items()->sole()->quantity)->toBe(2)
        ->and(session('inertia.flash_data.toast'))->toBe(['type' => 'error', 'message' => 'Only unpaid orders can be changed.']);

    $this->actingAs($this->owner)->get(route('orders.items.edit', $this->order))->assertRedirect(route('orders.show', $this->order));
});

test('the edit page lists current items with their ordered prices', function (): void {
    $this->tee->product->update(['status' => false]);

    $this->actingAs($this->owner)->get(route('orders.items.edit', $this->order))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('orders/edit-items')
            ->where('order.items.0.product_variation_id', $this->tee->id)
            ->where('order.items.0.unit_price', '100.00')
            ->where('products', fn ($products): bool => collect($products)->pluck('name')->sort()->values()->all() === ['Black Tee', 'Cap']));

    $this->actingAs($this->owner)->get(route('orders.show', $this->order))
        ->assertInertia(fn (Assert $page): Assert => $page->where('actions.can_edit_items', true));
});

test('another business order answers 404 and members without order access are refused', function (): void {
    $foreignOrder = Order::factory()->create();
    $memberWithoutRole = User::factory()->create();
    $this->business->members()->attach($memberWithoutRole);

    $this->actingAs($this->owner)->get(route('orders.items.edit', $foreignOrder))->assertNotFound();
    $this->actingAs($this->owner)
        ->put(route('orders.items.update', $foreignOrder), ['items' => [['product_variation_id' => $this->tee->id, 'quantity' => 1]]])
        ->assertNotFound();
    $this->actingAs($memberWithoutRole)->get(route('orders.items.edit', $this->order))->assertForbidden();
});
