<?php

declare(strict_types=1);

use App\Actions\AdvanceFulfillment;
use App\Actions\BuildOrderWhatsAppLink;
use App\Actions\CancelOrder;
use App\Actions\CreateOrder;
use App\Enums\FulfillmentStatus;
use App\Enums\PaymentMethod;
use App\Models\Business;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->business = Business::factory()->create(['name' => 'Kofi Threads', 'country' => 'GH', 'currency' => 'GHS']);
    $product = Product::factory()->for($this->business)->create(['name' => 'Black Tee', 'price' => '150.00']);

    $this->order = app(CreateOrder::class)->handle(
        $this->business,
        ['name' => 'Ama', 'phone' => '024 123 4567', 'address' => '12 Oxford St'],
        [['product_variation_id' => $product->variations()->sole()->id, 'quantity' => 2]],
        ['notes' => 'Internal: VIP customer'],
        PaymentMethod::MobileMoney,
    );
});

test('the customer opens their order from the link without logging in', function (): void {
    $this->get(route('public-orders.show', $this->order->public_token))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('public/order')
            ->where('business.name', 'Kofi Threads')
            ->where('order.order_number', 1001)
            ->where('order.total', '300.00')
            ->where('order.items.0.product_name', 'Black Tee')
            ->where('order.delivery.delivery_address', '12 Oxford St')
            ->where('order.accepts_delivery_changes', true)
            ->missing('order.notes')
            ->missing('order.id')
            ->missing('order.created_by'));
});

test('an unknown or deleted order link answers 404', function (): void {
    $this->get(route('public-orders.show', 'not-a-real-token'))->assertNotFound();

    $this->order->delete();

    $this->get(route('public-orders.show', $this->order->public_token))->assertNotFound();
});

test('the customer can confirm their delivery details', function (): void {
    $this->put(route('public-orders.delivery.update', $this->order->public_token), [
        'delivery_address' => '4 Ring Road',
        'delivery_city' => 'Osu',
        'delivery_latitude' => 5.5563,
        'delivery_longitude' => -0.1822,
        'delivery_mapbox_id' => 'ring-road-mapbox-id',
        'delivery_landmark' => 'Behind the Total station',
        'notes' => 'trying to change notes',
    ])->assertRedirect();

    $this->order->refresh();

    expect($this->order->delivery_address)->toBe('4 Ring Road')
        ->and($this->order->delivery_latitude)->toBe(5.5563)
        ->and($this->order->delivery_mapbox_id)->toBe('ring-road-mapbox-id')
        ->and($this->order->delivery_landmark)->toBe('Behind the Total station')
        ->and($this->order->notes)->toBe('Internal: VIP customer');
});

test('an address is required', function (): void {
    $this->put(route('public-orders.delivery.update', $this->order->public_token), ['delivery_address' => ''])
        ->assertSessionHasErrors('delivery_address');
});

test('delivery details are locked once the order is being prepared or closed', function (Closure $prepare): void {
    $prepare($this->order);

    $this->put(route('public-orders.delivery.update', $this->order->public_token), [
        'delivery_address' => 'Somewhere else',
        'delivery_latitude' => 5.6,
        'delivery_longitude' => -0.2,
        'delivery_mapbox_id' => 'somewhere-else',
    ])
        ->assertRedirect();

    expect($this->order->refresh()->delivery_address)->toBe('12 Oxford St')
        ->and(session('inertia.flash_data.toast.type'))->toBe('error');
})->with([
    'being prepared' => fn (Order $order) => app(AdvanceFulfillment::class)->handle(
        tap($order, fn () => app(App\Actions\MarkOrderPaid::class)->handle($order)),
        FulfillmentStatus::Preparing,
    ),
    'cancelled' => fn (Order $order) => app(CancelOrder::class)->handle($order),
]);

test('the WhatsApp link opens a chat with the customer, prefilled with the order', function (): void {
    $url = app(BuildOrderWhatsAppLink::class)->handle($this->order);

    expect($url)->toStartWith('https://wa.me/233241234567?text=');

    $message = rawurldecode(mb_substr($url, mb_strpos($url, '?text=') + 6));

    expect($message)
        ->toContain('Hi Ama,')
        ->toContain('order #1001 from Kofi Threads')
        ->toContain('• 2 × Black Tee — GH₵300.00')
        ->toContain('*Total: GH₵300.00*')
        ->toContain(route('public-orders.show', $this->order->public_token))
        ->toContain('Track it any time at '.route('order-tracking.show').' with code *'.$this->order->tracking_code.'*');
});

test('the merchant order page offers the WhatsApp and copy links', function (): void {
    $this->seed(RoleSeeder::class);
    $owner = User::factory()->create();
    $this->business->members()->attach($owner);
    setPermissionsTeamId($this->business->id);
    $owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);

    $this->actingAs($owner)->get(route('orders.show', $this->order))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('share.url', route('public-orders.show', $this->order->public_token))
            ->where('share.whatsapp_url', fn (string $url): bool => str_starts_with($url, 'https://wa.me/233241234567?text=')));
});

test('the confirmed location is saved to the customer and used for their next order', function (): void {
    $this->put(route('public-orders.delivery.update', $this->order->public_token), [
        'delivery_address' => '4 Ring Road',
        'delivery_city' => 'Osu',
        'delivery_latitude' => 5.5563,
        'delivery_longitude' => -0.1822,
        'delivery_mapbox_id' => 'ring-road-mapbox-id',
        'delivery_landmark' => 'Behind the Total station',
    ])->assertSessionHasNoErrors();

    $customer = $this->order->customer->refresh();

    expect($customer->address)->toBe('4 Ring Road')
        ->and($customer->mapbox_id)->toBe('ring-road-mapbox-id')
        ->and($customer->landmark)->toBe('Behind the Total station');

    $nextOrder = app(CreateOrder::class)->handle(
        $this->business,
        $customer,
        [['product_variation_id' => $this->order->items->first()->product_variation_id, 'quantity' => 1]],
        [],
        PaymentMethod::Cash,
    );

    expect($nextOrder->delivery_address)->toBe('4 Ring Road')
        ->and($nextOrder->delivery_landmark)->toBe('Behind the Total station');
});

test('the order page lets the customer chat with the shop on WhatsApp', function (): void {
    $this->business->forceFill(['phone' => '+233201112222'])->save();

    $this->get(route('public-orders.show', $this->order->public_token))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('business.whatsapp_url', 'https://wa.me/233201112222?text='.rawurlencode('Hi Kofi Threads, about my order #1001')));
});

test('the WhatsApp chat is left out when the shop has no phone number', function (): void {
    $this->business->forceFill(['phone' => null])->save();

    $this->get(route('public-orders.show', $this->order->public_token))
        ->assertInertia(fn (Assert $page): Assert => $page->where('business.whatsapp_url', null));
});
