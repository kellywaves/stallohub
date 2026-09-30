<?php

declare(strict_types=1);

use App\Actions\CreateOrder;
use App\Actions\RecordInventoryTransaction;
use App\Enums\InventoryTransactionType;
use App\Enums\PaymentMethod;
use App\Models\Business;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);

    $this->business = Business::factory()->create();
    $this->owner = inventoryMember($this->business, Role::BUSINESS_OWNER);
    $this->shirt = Product::factory()->tracked()->for($this->business)->create(['name' => 'Kente Shirt']);
    $this->bag = Product::factory()->tracked()->for($this->business)->create(['name' => 'Leather Bag']);

    $record = app(RecordInventoryTransaction::class);
    $record->handle($this->shirt->variations()->sole(), InventoryTransactionType::Purchase, 10, 'Supplier delivery', $this->owner);
    $record->handle($this->bag->variations()->sole(), InventoryTransactionType::Adjustment, 3, 'Recount', $this->owner);
});

function inventoryMember(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

test('the ledger lists this business stock movements newest first', function (): void {
    $this->travel(1)->minute();
    app(RecordInventoryTransaction::class)->handle($this->shirt->variations()->sole(), InventoryTransactionType::Adjustment, -1, 'Damaged');

    $foreign = Product::factory()->create();
    app(RecordInventoryTransaction::class)->handle($foreign->variations()->sole(), InventoryTransactionType::Purchase, 5);

    $this->actingAs($this->owner)->get(route('inventory.index'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('inventory/index')
            ->has('transactions.data', 3)
            ->where('transactions.data.0.quantity', -1)
            ->where('transactions.data.0.notes', 'Damaged')
            ->where('transactions.data.0.by', null)
            ->where('transactions.data.2.by', $this->owner->name)
            ->has('productOptions', 2));
});

test('the ledger can be filtered by type, product and search', function (array $query, string $expectedProduct): void {
    $this->actingAs($this->owner)->get(route('inventory.index', $query))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('transactions.data', 1)
            ->where('transactions.data.0.product.name', $expectedProduct));
})->with([
    'type' => [['type' => 'purchase'], 'Kente Shirt'],
    'search by product' => [['search' => 'leather'], 'Leather Bag'],
    'search by notes' => [['search' => 'supplier'], 'Kente Shirt'],
]);

test('filtering by product uses the product id', function (): void {
    $this->actingAs($this->owner)->get(route('inventory.index', ['product' => $this->bag->id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('transactions.data', 1)
            ->where('transactions.data.0.product.id', $this->bag->id));
});

test('movements caused by an order link back to it', function (): void {
    $order = app(CreateOrder::class)->handle(
        $this->business,
        ['name' => 'Ama', 'phone' => '0241234567'],
        [['product_variation_id' => $this->shirt->variations()->sole()->id, 'quantity' => 2]],
        [],
        PaymentMethod::Cash,
    );

    $this->actingAs($this->owner)->get(route('inventory.index', ['type' => 'reservation']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('transactions.data', 1)
            ->where('transactions.data.0.quantity', -2)
            ->where('transactions.data.0.reference', ['type' => 'order', 'id' => $order->id, 'label' => 'Order #1001']));
});

test('movements of a deleted product stay in the ledger', function (): void {
    $this->bag->delete();

    $this->actingAs($this->owner)->get(route('inventory.index', ['product' => $this->bag->id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('transactions.data.0.product.deleted', true));
});

test('staff can read the ledger', function (): void {
    $staff = inventoryMember($this->business, Role::STAFF);

    $this->actingAs($staff)->get(route('inventory.index'))->assertOk();
});

test('users without product access or a business cannot open it', function (): void {
    $outsider = User::factory()->create();

    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    $this->actingAs($outsider)->get(route('inventory.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('inventory.index'))->assertNotFound();
});
