<?php

declare(strict_types=1);

use App\Actions\RecordInventoryTransaction;
use App\Enums\FulfillmentStatus;
use App\Enums\InventoryTransactionType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);

    $this->business = Business::factory()->create(['country' => 'GH']);
    $this->owner = orderMember($this->business, Role::BUSINESS_OWNER);
    $this->product = Product::factory()->tracked()->for($this->business)->create(['price' => '50.00']);
    $this->variation = $this->product->variations()->sole();
    app(RecordInventoryTransaction::class)->handle($this->variation, InventoryTransactionType::Purchase, 10);
});

function orderMember(Business $business, string $role): User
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
function orderPayload(string $variationId, array $overrides = []): array
{
    return [
        'customer' => ['name' => 'Ama Mensah', 'phone' => '024 123 4567'],
        'items' => [['product_variation_id' => $variationId, 'quantity' => 3]],
        'payment_method' => 'mobile_money',
        ...$overrides,
    ];
}

test('an owner creates an order for a new customer', function (): void {
    $response = $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id));

    $order = Order::query()->sole();

    $response->assertRedirect(route('orders.show', $order));

    expect($order->order_number)->toBe(1001)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->total)->toBe('150.00')
        ->and($order->created_by)->toBe($this->owner->id)
        ->and($order->customer->phone)->toBe('+233241234567')
        ->and($order->delivery_address)->toBeNull()
        ->and($this->variation->refresh()->stock_quantity)->toBe(7);
});

test('the order charges for the goods only, delivery is paid to the rider', function (): void {
    $this->actingAs($this->owner)
        ->post(route('orders.store'), orderPayload($this->variation->id, ['delivery_fee' => '25.00', 'discount' => '5.00']))
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    expect($order->subtotal)->toBe('150.00')
        ->and($order->total)->toBe('145.00')
        ->and($order->getAttributes())->not->toHaveKey('delivery_fee');
});

test('an order can be placed for an existing customer', function (): void {
    $customer = Customer::factory()->for($this->business)->create();

    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id, [
        'customer_id' => $customer->id,
        'customer' => null,
    ]))->assertSessionHasNoErrors();

    expect(Order::query()->sole()->customer_id)->toBe($customer->id)
        ->and(Customer::query()->count())->toBe(1);
});

test("the merchant does not enter delivery: a repeat customer's saved location is used", function (): void {
    $customer = Customer::factory()->for($this->business)->create();

    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id, [
        'customer_id' => $customer->id,
        'customer' => null,
        'delivery_address' => 'Typed by the merchant',
        'delivery_city' => 'Kumasi',
    ]))->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    expect($order->delivery_address)->toBe($customer->address)
        ->and($order->delivery_city)->toBe($customer->city)
        ->and($order->delivery_latitude)->toBe($customer->latitude)
        ->and($order->delivery_longitude)->toBe($customer->longitude)
        ->and($order->delivery_mapbox_id)->toBe($customer->mapbox_id);
});

test('order input is validated', function (array $overrides, string $field): void {
    $overrides = json_decode(str_replace('__variation__', $this->variation->id, json_encode($overrides)), true);

    $this->actingAs($this->owner)
        ->post(route('orders.store'), orderPayload($this->variation->id, $overrides))
        ->assertSessionHasErrors($field);

    expect(Order::query()->exists())->toBeFalse()
        ->and($this->variation->refresh()->stock_quantity)->toBe(10);
})->with([
    'no customer' => [['customer' => null], 'customer.name'],
    'no items' => [['items' => []], 'items'],
    'zero quantity' => [['items' => [['product_variation_id' => 'x', 'quantity' => 0]]], 'items.0.quantity'],
    'unknown payment method' => [['payment_method' => 'bitcoin'], 'payment_method'],
    'removed on-delivery method' => [['payment_method' => 'cash_on_delivery'], 'payment_method'],
    'more than in stock' => [['items' => [['product_variation_id' => '__variation__', 'quantity' => 11]]], 'items.0.quantity'],
    'discount above total' => [['discount' => '500'], 'discount'],
    'unknown product' => [['items' => [['product_variation_id' => 'not-a-real-id', 'quantity' => 1]]], 'items.0.product_variation_id'],
]);

test('products and customers of another business cannot be used', function (): void {
    $foreignVariation = Product::factory()->create()->variations()->sole();
    $foreignCustomer = Customer::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('orders.store'), orderPayload($foreignVariation->id))
        ->assertSessionHasErrors('items.0.product_variation_id');

    $this->actingAs($this->owner)
        ->post(route('orders.store'), orderPayload($this->variation->id, ['customer_id' => $foreignCustomer->id, 'customer' => null]))
        ->assertSessionHasErrors('customer_id');
});

test('payment, fulfillment and completion through the order screens', function (): void {
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id));
    $order = Order::query()->sole();

    $this->actingAs($this->owner)->put(route('orders.payment.update', $order), ['payment_status' => 'paid'])->assertRedirect();

    foreach (['preparing', 'ready', 'assigned', 'picked_up', 'out_for_delivery', 'delivered'] as $step) {
        $this->actingAs($this->owner)->put(route('orders.fulfillment.update', $order), ['fulfillment_status' => $step])->assertRedirect();
    }

    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->fulfillment_status)->toBe(FulfillmentStatus::Delivered)
        ->and($this->variation->refresh()->stock_quantity)->toBe(7);
});

test('skipping a fulfillment step is refused with a toast', function (): void {
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id, ['already_paid' => '1']));
    $order = Order::query()->sole();

    $this->actingAs($this->owner)
        ->from(route('orders.show', $order))
        ->put(route('orders.fulfillment.update', $order), ['fulfillment_status' => 'delivered'])
        ->assertRedirect(route('orders.show', $order));

    expect($order->refresh()->fulfillment_status)->toBe(FulfillmentStatus::Unfulfilled)
        ->and(session('inertia.flash_data.toast'))->toBe(['type' => 'error', 'message' => 'This order must be marked preparing first.']);
});

test('an unpaid order cannot be moved along in fulfillment', function (): void {
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id));
    $order = Order::query()->sole();

    $this->actingAs($this->owner)
        ->from(route('orders.show', $order))
        ->put(route('orders.fulfillment.update', $order), ['fulfillment_status' => 'preparing'])
        ->assertRedirect(route('orders.show', $order));

    expect($order->refresh()->fulfillment_status)->toBe(FulfillmentStatus::Unfulfilled)
        ->and(session('inertia.flash_data.toast'))->toBe(['type' => 'error', 'message' => 'Confirm this order or mark it as paid before preparing it.']);
});

test('a refused transition comes back as an error toast, not a server error', function (): void {
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id, ['already_paid' => '1']));
    $order = Order::query()->sole();

    $this->actingAs($this->owner)
        ->from(route('orders.show', $order))
        ->post(route('orders.cancellation.store', $order))
        ->assertRedirect(route('orders.show', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed)
        ->and(session('inertia.flash_data.toast'))->toBe(['type' => 'error', 'message' => 'Paid orders cannot be cancelled.']);
});

test('cancelling an unpaid order through the screen releases its stock', function (): void {
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id));
    $order = Order::query()->sole();

    $this->actingAs($this->owner)->post(route('orders.cancellation.store', $order))->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($this->variation->refresh()->stock_quantity)->toBe(10);
});

test('the order page lists items, stock movements and only the allowed actions', function (): void {
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id, ['payment_method' => 'cash']));
    $order = Order::query()->sole();

    $this->actingAs($this->owner)->get(route('orders.show', $order))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('orders/show')
            ->where('order.items.0.quantity', 3)
            ->where('order.items.0.unit_price', '50.00')
            ->where('stockMovements.0.quantity', -3)
            ->where('actions.can_confirm', true)
            ->where('actions.can_mark_paid', true)
            ->where('actions.can_cancel', true)
            ->where('actions.next_fulfillment_step', null)
            ->missing('order.public_token'));
});

test('a paid order offers the next fulfillment step', function (): void {
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id, ['already_paid' => '1']));
    $order = Order::query()->sole();

    $this->actingAs($this->owner)->get(route('orders.show', $order))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('actions.can_confirm', false)
            ->where('actions.can_mark_paid', false)
            ->where('actions.can_cancel', false)
            ->where('actions.next_fulfillment_step', ['value' => 'preparing', 'label' => 'Preparing']));
});

test('confirming a pay on delivery order through the screen lets it be prepared before payment', function (): void {
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id, ['payment_method' => 'cash']));
    $order = Order::query()->sole();

    $this->actingAs($this->owner)->post(route('orders.confirmation.store', $order))->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($order->expires_at)->toBeNull();

    $this->actingAs($this->owner)->get(route('orders.show', $order))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('actions.can_confirm', false)
            ->where('actions.can_mark_paid', true)
            ->where('actions.next_fulfillment_step', ['value' => 'preparing', 'label' => 'Preparing']));
});

test('only delivery details and notes can be edited after placing an order', function (): void {
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id));
    $order = Order::query()->sole();

    $this->actingAs($this->owner)->put(route('orders.update', $order), [
        'delivery_address' => 'New address',
        'delivery_latitude' => 5.6,
        'delivery_longitude' => -0.2,
        'delivery_mapbox_id' => 'new-mapbox-id',
        'notes' => 'Call before arriving',
        'total' => '1.00',
    ])->assertRedirect();

    $order->refresh();

    expect($order->delivery_address)->toBe('New address')
        ->and($order->notes)->toBe('Call before arriving')
        ->and($order->total)->toBe('150.00');
});

test('the order list filters by status and finds orders by number or phone', function (): void {
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id, ['items' => [['product_variation_id' => $this->variation->id, 'quantity' => 1]]]));
    $this->actingAs($this->owner)->post(route('orders.store'), orderPayload($this->variation->id, [
        'customer' => ['name' => 'Kofi', 'phone' => '0209999999'],
        'items' => [['product_variation_id' => $this->variation->id, 'quantity' => 1]],
        'payment_method' => 'cash',
        'already_paid' => '1',
    ]));
    Order::factory()->create();

    $this->actingAs($this->owner)->get(route('orders.index'))
        ->assertInertia(fn (Assert $page): Assert => $page->component('orders/index')->has('orders.data', 2));
    $this->actingAs($this->owner)->get(route('orders.index', ['status' => 'confirmed']))
        ->assertInertia(fn (Assert $page): Assert => $page->has('orders.data', 1)->where('orders.data.0.customer.name', 'Kofi'));
    $this->actingAs($this->owner)->get(route('orders.index', ['search' => '#1001']))
        ->assertInertia(fn (Assert $page): Assert => $page->has('orders.data', 1)->where('orders.data.0.order_number', 1001));
    $this->actingAs($this->owner)->get(route('orders.index', ['search' => '999999']))
        ->assertInertia(fn (Assert $page): Assert => $page->has('orders.data', 1)->where('orders.data.0.customer.name', 'Kofi'));

    $trackingCode = $this->business->orders()->where('order_number', 1002)->value('tracking_code');
    $this->actingAs($this->owner)->get(route('orders.index', ['search' => mb_strtolower($trackingCode)]))
        ->assertInertia(fn (Assert $page): Assert => $page->has('orders.data', 1)->where('orders.data.0.tracking_code', $trackingCode));
});

test('the create page offers active products and searches customers on demand', function (): void {
    Product::factory()->inactive()->for($this->business)->create();
    Customer::factory()->for($this->business)->create(['name' => 'Ama Mensah', 'phone' => '+233241234567']);

    $this->actingAs($this->owner)->get(route('orders.create'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('orders/create')
            ->has('products', 1)
            ->where('products.0.variations.0.stock_quantity', 10)
            ->missing('customerResults'));

    $this->actingAs($this->owner)->get(route('orders.create', ['customer_search' => '024 1234']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->reloadOnly('customerResults', fn (Assert $reload): Assert => $reload
                ->where('customerResults.0.name', 'Ama Mensah')));
});

test('staff can take orders and move them along but not see other businesses', function (): void {
    $staff = orderMember($this->business, Role::STAFF);
    $foreignOrder = Order::factory()->create();

    $this->actingAs($staff)->post(route('orders.store'), orderPayload($this->variation->id))->assertSessionHasNoErrors();
    $order = Order::query()->where('business_id', $this->business->id)->sole();

    $this->actingAs($staff)->put(route('orders.payment.update', $order), ['payment_status' => 'paid'])->assertRedirect();

    $this->actingAs($staff)->get(route('orders.show', $foreignOrder))->assertNotFound();
    $this->actingAs($staff)->put(route('orders.payment.update', $foreignOrder), ['payment_status' => 'paid'])->assertNotFound();
    $this->actingAs($staff)->post(route('orders.cancellation.store', $foreignOrder))->assertNotFound();
    $this->actingAs($staff)->post(route('orders.confirmation.store', $foreignOrder))->assertNotFound();
    $this->actingAs($staff)->put(route('orders.fulfillment.update', $foreignOrder), ['fulfillment_status' => 'ready'])->assertNotFound();

    expect($foreignOrder->refresh()->payment_status)->toBe(PaymentStatus::Pending);
});

test('an order can be left for the customer to pay online when the business takes online payments', function (): void {
    config(['services.paystack.secret_key' => 'sk_test_secret']);
    $this->business->forceFill(['paystack_subaccount_code' => 'ACCT_kofi'])->save();

    $this->actingAs($this->owner)
        ->post(route('orders.store'), orderPayload($this->variation->id, ['payment_method' => 'online']))
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    expect($order->payment_method)->toBe(PaymentMethod::Online)
        ->and($order->isPaid())->toBeFalse();
});

test('online payment needs payouts and cannot be combined with already paid', function (array $overrides, string $message): void {
    config(['services.paystack.secret_key' => 'sk_test_secret']);

    $this->actingAs($this->owner)
        ->post(route('orders.store'), orderPayload($this->variation->id, ['payment_method' => 'online', ...$overrides]))
        ->assertSessionHasErrors(['payment_method' => $message]);

    expect(Order::query()->exists())->toBeFalse();
})->with([
    'no payout account' => [[], 'Set up payouts before taking online payments.'],
    'already paid' => [['already_paid' => true], 'Choose how the customer paid.'],
]);

test('the create page offers online payment only once payouts are set up', function (): void {
    config(['services.paystack.secret_key' => 'sk_test_secret']);

    $this->actingAs($this->owner)->get(route('orders.create'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('onlinePayments', ['available' => false, 'can_set_up' => true])
            ->where('paymentMethods', PaymentMethod::channelOptions()));

    $this->business->forceFill(['paystack_subaccount_code' => 'ACCT_kofi'])->save();

    $this->actingAs(orderMember($this->business, Role::STAFF))->get(route('orders.create'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('onlinePayments', ['available' => true, 'can_set_up' => false]));
});
