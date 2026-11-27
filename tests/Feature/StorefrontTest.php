<?php

declare(strict_types=1);

use App\Actions\RecordInventoryTransaction;
use App\Enums\BusinessStatus;
use App\Enums\InventoryTransactionType;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Models\Business;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Notifications\OrderPaymentReceived;
use App\Notifications\OrderPlacedOnDelivery;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->business = Business::factory()->create(['name' => 'Kofi Threads', 'country' => 'GH', 'currency' => 'GHS']);
    $this->product = Product::factory()->tracked()->for($this->business)->create(['name' => 'Black Tee', 'price' => '150.00', 'cost_price' => '60.00']);
    $this->variation = $this->product->variations()->sole();
    app(RecordInventoryTransaction::class)->handle($this->variation, InventoryTransactionType::Purchase, 5);
});

/**
 * @return array<string, mixed>
 */
function checkoutPayload(string $variationId, array $overrides = []): array
{
    return [
        'name' => 'Ama Mensah',
        'phone' => '024 123 4567',
        'items' => [['product_variation_id' => $variationId, 'quantity' => 2]],
        'delivery_address' => '12 Oxford St',
        'delivery_city' => 'Osu',
        'delivery_country' => 'GH',
        'delivery_latitude' => 5.5563,
        'delivery_longitude' => -0.1823,
        'delivery_mapbox_id' => 'dXJuOm1ieHBsYzo',
        'delivery_landmark' => 'Near the Shell station',
        'notes' => 'Please call on arrival',
        'payment_option' => 'on_delivery',
        ...$overrides,
    ];
}

test('every business has its own store link showing only what is on sale', function (): void {
    Product::factory()->for($this->business)->inactive()->create(['name' => 'Old Stock']);
    Product::factory()->create(['name' => 'Someone Else Tee']);
    $soldOut = Product::factory()->tracked()->for($this->business)->create(['name' => 'Sold Out Cap']);

    $this->get(route('storefront.show', $this->business))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('public/store')
            ->where('business.name', 'Kofi Threads')
            ->where('business.slug', $this->business->slug)
            ->where('business.accepts_online_payments', false)
            ->where('business.cover_url', null)
            ->has('products', 2)
            ->where('products.0.name', 'Black Tee')
            ->where('products.0.variations.0.price', '150.00')
            ->where('products.0.variations.0.in_stock', true)
            ->missing('products.0.variations.0.stock_quantity')
            ->missing('products.0.cost_price')
            ->where('products.1.name', $soldOut->name)
            ->where('products.1.in_stock', false));

    expect(route('storefront.show', $this->business))->toEndWith('/s/'.$this->business->slug);
});

test('stores of businesses that are not active, or do not exist, answer 404', function (): void {
    $this->get(route('storefront.show', 'no-such-shop'))->assertNotFound();

    $suspended = Business::factory()->suspended()->create();
    $this->get(route('storefront.show', $suspended))->assertNotFound();
    $this->post(route('storefront.orders.store', $suspended), checkoutPayload($this->variation->id))->assertNotFound();

    expect(Order::query()->count())->toBe(0);
});

test('a store that is not live shows shoppers a noindex unavailable page with a 404 status', function (): void {
    $paused = Business::factory()->create(['status' => BusinessStatus::Paused, 'name' => 'Tonto Luxuries']);

    $this->get(route('storefront.show', $paused))
        ->assertNotFound()
        ->assertSee('noindex', false)
        ->assertDontSee('Tonto Luxuries')
        ->assertInertia(fn (Assert $page) => $page->component('public/store-unavailable'));
});

test('a customer orders from the store and pays on delivery', function (): void {
    $response = $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id));

    $order = Order::query()->sole();

    $response->assertRedirect(route('public-orders.show', $order->public_token));

    expect($order->business_id)->toBe($this->business->id)
        ->and($order->source)->toBe(OrderSource::Storefront)
        ->and($order->payment_method)->toBe(PaymentMethod::Cash)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->created_by)->toBeNull()
        ->and($order->total)->toBe('300.00')
        ->and($order->delivery_address)->toBe('12 Oxford St')
        ->and($order->delivery_landmark)->toBe('Near the Shell station')
        ->and($order->notes)->toBe('Please call on arrival')
        ->and($this->variation->refresh()->stock_quantity)->toBe(3)
        ->and($order->customer->name)->toBe('Ama Mensah')
        ->and($order->customer->address)->toBe('12 Oxford St');
});

test('a repeat customer is recognised by phone number', function (): void {
    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id));
    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id, [
        'name' => 'Ama M.',
        'phone' => '024 123 4567',
        'items' => [['product_variation_id' => $this->variation->id, 'quantity' => 1]],
    ]));

    expect(Customer::query()->sole()->name)->toBe('Ama Mensah')
        ->and(Order::query()->count())->toBe(2);
});

test('paying online sends the customer to the moolre checkout', function (): void {
    configureMoolre();

    Http::fake([
        'api.moolre.com/embed/link' => Http::response([
            'status' => 1,
            'code' => 'POS09',
            'data' => ['reference' => 'ML-1', 'authorization_url' => 'https://pos.moolre.com/pay/store123'],
        ]),
    ]);

    Notification::fake();

    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id, ['payment_option' => 'online']))
        ->assertRedirect('https://pos.moolre.com/pay/store123');

    expect(Order::query()->sole()->payment_method)->toBe(PaymentMethod::Online);

    // Online payers are only texted once the payment goes through.
    Notification::assertNothingSent();
});

test('paying online goes through paystack when paystack is the active provider', function (): void {
    configurePaystack();
    Http::fake(['api.paystack.co/transaction/initialize' => Http::response([
        'status' => true, 'message' => 'Authorization URL created',
        'data' => ['authorization_url' => 'https://checkout.paystack.com/store123'],
    ])]);

    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id, ['payment_option' => 'online']))
        ->assertRedirect('https://checkout.paystack.com/store123');

    expect(Order::query()->sole()->payments()->sole()->provider)->toBe(PaymentProvider::Paystack);
});

test('online payment is refused and not offered while it is switched off', function (): void {
    configureMoolre(['enabled' => false]);
    Http::fake();

    $this->get(route('storefront.show', $this->business))
        ->assertInertia(fn (Assert $page): Assert => $page->where('business.accepts_online_payments', false));

    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id, ['payment_option' => 'online']))
        ->assertSessionHasErrors(['payment_option' => 'This shop only takes payment on delivery.']);

    expect(Order::query()->count())->toBe(0);
    Http::assertNothingSent();
});

test('checkout is validated and nothing is ordered on failure', function (array $overrides, string $field): void {
    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id, $overrides))
        ->assertSessionHasErrors($field);

    expect(Order::query()->count())->toBe(0)
        ->and($this->variation->refresh()->stock_quantity)->toBe(5);
})->with([
    'no name' => [['name' => ''], 'name'],
    'no phone' => [['phone' => ''], 'phone'],
    'empty cart' => [['items' => []], 'items'],
    'no delivery address' => [['delivery_address' => null, 'delivery_mapbox_id' => null], 'delivery_address'],
    'unknown payment option' => [['payment_option' => 'bitcoin'], 'payment_option'],
]);

test('more than is in stock cannot be ordered', function (): void {
    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id, [
        'items' => [['product_variation_id' => $this->variation->id, 'quantity' => 6]],
    ]))->assertSessionHasErrors('items.0.quantity');

    expect(Order::query()->count())->toBe(0)
        ->and($this->variation->refresh()->stock_quantity)->toBe(5);
});

test('products of another business cannot be ordered from this store', function (): void {
    $foreign = Product::factory()->create()->variations()->sole();

    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($foreign->id))
        ->assertSessionHasErrors('items.0.product_variation_id');

    expect(Order::query()->count())->toBe(0);
});

test('the order page links back to the store', function (): void {
    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id));

    $this->get(route('public-orders.show', Order::query()->sole()->public_token))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('business.store_url', route('storefront.show', $this->business))
            ->where('order.payment_method', 'Cash'));
});

test('a shopper checks a coupon at checkout and gets its rules without reserving a use', function (): void {
    $coupon = Coupon::factory()->for($this->business)->create(['code' => 'TEN', 'value' => '10.00', 'minimum_order_amount' => '100.00']);

    $this->postJson(route('storefront.coupon-check', $this->business), ['coupon_code' => ' ten '])
        ->assertOk()
        ->assertJson([
            'code' => 'TEN',
            'type' => 'percentage',
            'value' => '10.00',
            'minimum_order_amount' => '100.00',
        ]);

    expect($coupon->redemptions()->count())->toBe(0);
});

test('checking a coupon at checkout explains why it cannot be used and ignores other stores codes', function (): void {
    Coupon::factory()->for($this->business)->create(['code' => 'OLD', 'expires_at' => now()->subDay()]);
    Coupon::factory()->create(['code' => 'ELSEWHERE']);

    $this->postJson(route('storefront.coupon-check', $this->business), ['coupon_code' => 'OLD'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['coupon_code' => 'This coupon has expired.']);

    $this->postJson(route('storefront.coupon-check', $this->business), ['coupon_code' => 'ELSEWHERE'])
        ->assertJsonValidationErrors(['coupon_code' => 'That coupon code is not valid.']);
});

test('a storefront order placed with a coupon gets its discount', function (): void {
    Coupon::factory()->for($this->business)->create(['code' => 'TEN', 'value' => '10.00']);

    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id, ['coupon_code' => 'TEN']));

    expect(Order::query()->sole())
        ->coupon_discount->toBe('30.00')
        ->total->toBe('270.00');
});

test('a customer paying on delivery is texted their order link at checkout', function (): void {
    Notification::fake();

    $this->post(route('storefront.orders.store', $this->business), checkoutPayload($this->variation->id));

    $order = Order::query()->sole();

    Notification::assertSentOnDemand(
        OrderPlacedOnDelivery::class,
        fn (OrderPlacedOnDelivery $notification, array $channels, AnonymousNotifiable $notifiable): bool => $channels === ['sms']
            && $notifiable->routes === ['sms' => '+233241234567']
            && $notification->toSms($notifiable)->content === 'Kofi Threads: order #1001 received (GHS 300.00). Pay on delivery. Track & chat: '.route('public-orders.show', $order->public_token),
    );
    Notification::assertNotSentTo(new AnonymousNotifiable, OrderPaymentReceived::class);
});
