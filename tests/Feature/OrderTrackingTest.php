<?php

declare(strict_types=1);

use App\Actions\AdvanceFulfillment;
use App\Actions\AssignOrderTrackingCode;
use App\Actions\ConfirmOrderDelivery;
use App\Actions\CreateOrder;
use App\Actions\MarkOrderPaid;
use App\Enums\FulfillmentStatus;
use App\Enums\PaymentMethod;
use App\Models\Business;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->business = Business::factory()->create(['name' => 'Kofi Kicks', 'country' => 'GH', 'currency' => 'GHS']);
    $socks = Product::factory()->for($this->business)->create(['name' => 'Ankle Socks', 'price' => '20.00']);
    $sneakers = Product::factory()->for($this->business)->create(['name' => 'Air Max Sneakers', 'price' => '600.00']);

    $this->order = app(CreateOrder::class)->handle(
        $this->business,
        ['name' => 'Ama', 'phone' => '024 123 4567', 'address' => '12 Oxford St'],
        [
            ['product_variation_id' => $socks->variations()->sole()->id, 'quantity' => 2],
            ['product_variation_id' => $sneakers->variations()->sole()->id, 'quantity' => 1],
        ],
        [],
        PaymentMethod::MobileMoney,
    );
});

test('a new order is coded after its shop and its most valuable item', function (): void {
    expect($this->business->order_prefix)->toBe('KOFI')
        ->and($this->order->tracking_code)->toBe('KOFI-AMS-1001');
});

test('shops with similar names get distinct prefixes', function (string $name, string $prefix): void {
    expect(Business::factory()->create(['name' => $name])->order_prefix)->toBe($prefix);
})->with([
    'a clash is numbered' => ['Kofi Kitchen', 'KOFI2'],
    'a short first word borrows from the next' => ['A1 Shop', 'ASHO'],
    'a name without letters' => ['123 & 456', 'SHOP'],
]);

test('the item part is three letters from the product name', function (string $productName, string $segment): void {
    expect(app(AssignOrderTrackingCode::class)->itemSegment($productName))->toBe($segment);
})->with([
    'initials of three words' => ['Air Max Sneakers', 'AMS'],
    'only the first three words count' => ['Nike Air Max Sneakers', 'NAM'],
    'two words are topped up from the last' => ['Ankle Socks', 'ASO'],
    'one word gives its first letters' => ['Socks', 'SOC'],
    'accents and digits are dropped' => ['Café 90 Crème', 'CCR'],
    'a short name stays short' => ['TV', 'TV'],
    'no letters falls back' => ['1234', 'ORD'],
]);

test('the code does not change once given', function (): void {
    $this->order->items()->delete();

    expect(app(AssignOrderTrackingCode::class)->handle($this->order)->tracking_code)->toBe('KOFI-AMS-1001');
});

test('customers track several orders at once, however they type the codes', function (): void {
    $this->get(route('order-tracking.show', ['codes' => [' kofi-ams-1001 ', 'KOFI-XYZ-9999']]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('public/track')
            ->has('results', 2)
            ->where('results.0', [
                'code' => 'KOFI-AMS-1001',
                'found' => true,
                'business' => ['name' => 'Kofi Kicks', 'logo_url' => null],
                'status' => 'pending',
                'payment_status' => 'pending',
                'fulfillment_status' => 'unfulfilled',
                'items_count' => 2,
                'placed_at' => $this->order->created_at->toIso8601String(),
                'history' => [['description' => 'Order placed', 'at' => $this->order->created_at->toIso8601String()]],
            ])
            ->where('results.1', ['code' => 'KOFI-XYZ-9999', 'found' => false]));
});

test('the history lists every step the order went through, newest first', function (): void {
    app(MarkOrderPaid::class)->handle($this->order);
    app(ConfirmOrderDelivery::class)->handle($this->order, ['delivery_address' => '4 Ring Road']);
    $this->travel(2)->hours();
    app(AdvanceFulfillment::class)->handle($this->order, FulfillmentStatus::Preparing);

    $this->get(route('order-tracking.show', ['codes' => ['KOFI-AMS-1001']]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('results.0.history', [
            ['description' => 'The shop is preparing your order', 'at' => now()->toIso8601String()],
            ['description' => 'Order confirmed by the shop', 'at' => now()->subHours(2)->toIso8601String()],
            ['description' => 'Payment received', 'at' => now()->subHours(2)->toIso8601String()],
            ['description' => 'Order placed', 'at' => now()->subHours(2)->toIso8601String()],
        ]));
});

test('a deleted order cannot be tracked', function (): void {
    $this->order->delete();

    $this->get(route('order-tracking.show', ['codes' => ['KOFI-AMS-1001']]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('results.0.found', false));
});

test('at most ten codes are looked up at once', function (): void {
    $codes = array_map(fn (int $n): string => "KOFI-AMS-{$n}", range(1, 11));

    $this->get(route('order-tracking.show', ['codes' => $codes]))
        ->assertSessionHasErrors(['codes' => 'The codes field must not have more than 10 items.']);
});

test('lookups are rate limited so codes cannot be guessed quickly', function (): void {
    foreach (range(1, 10) as $attempt) {
        $this->get(route('order-tracking.show', ['codes' => ["KOFI-AMS-{$attempt}"]]))->assertOk();
    }

    $this->get(route('order-tracking.show', ['codes' => ['KOFI-AMS-1001']]))->assertTooManyRequests();
});

test('an order number alone does not find an order', function (): void {
    $this->get(route('order-tracking.show', ['codes' => ['1001']]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('results.0.found', false));
});
