<?php

declare(strict_types=1);

use App\Actions\CancelOrder;
use App\Actions\CreateOrder;
use App\Actions\MarkOrderPaid;
use App\Enums\PaymentMethod;
use App\Models\Business;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);

    $this->business = Business::factory()->create(['country' => 'GH', 'currency' => 'GHS']);
    $this->owner = couponMember($this->business, Role::BUSINESS_OWNER);
    $this->tee = Product::factory()->for($this->business)->create(['price' => '100.00'])->variations()->sole();
});

function couponMember(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

/**
 * An unpaid order for three GHS 100 tees (subtotal 300).
 */
function couponOrder(Business $business, ProductVariation $variation, string $phone = '024 123 4567', array $details = []): Order
{
    return app(CreateOrder::class)->handle(
        $business,
        ['name' => 'Ama', 'phone' => $phone],
        [['product_variation_id' => $variation->id, 'quantity' => 3]],
        $details,
        PaymentMethod::MobileMoney,
    );
}

test('owners create coupons with a normalised code that is unique within the business', function (): void {
    Coupon::factory()->create(['code' => 'WELCOME10']);

    $this->actingAs($this->owner)->post(route('coupons.store'), [
        'code' => ' welcome10 ',
        'type' => 'percentage',
        'value' => '10',
        'maximum_discount' => '25',
        'status' => 'active',
    ])->assertSessionHasNoErrors();

    expect($this->business->coupons()->sole()->code)->toBe('WELCOME10');

    $this->actingAs($this->owner)
        ->post(route('coupons.store'), ['code' => 'Welcome10', 'type' => 'fixed', 'value' => '5', 'status' => 'active'])
        ->assertSessionHasErrors(['code' => 'You already have a coupon with this code.']);
});

test('coupon input is validated', function (array $overrides, string $field): void {
    $this->actingAs($this->owner)
        ->post(route('coupons.store'), [...['code' => 'SAVE', 'type' => 'percentage', 'value' => '10', 'status' => 'active'], ...$overrides])
        ->assertSessionHasErrors($field);
})->with([
    'percentage over 100' => [['value' => '120'], 'value'],
    'zero value' => [['value' => '0'], 'value'],
    'spaces in code' => [['code' => 'SAVE 10'], 'code'],
    'ends before it starts' => [['starts_at' => '2026-10-10', 'expires_at' => '2026-10-01'], 'expires_at'],
]);

test('staff cannot manage coupons and another business coupon answers 404', function (): void {
    $staff = couponMember($this->business, Role::STAFF);

    $this->actingAs($staff)->get(route('coupons.index'))->assertForbidden();
    $this->actingAs($staff)->post(route('coupons.store'), ['code' => 'X', 'type' => 'fixed', 'value' => '5', 'status' => 'active'])->assertForbidden();
    $this->actingAs($this->owner)->get(route('coupons.show', Coupon::factory()->create()))->assertNotFound();
});

test('a percentage coupon is capped at its maximum discount and stacks after the manual discount', function (): void {
    Coupon::factory()->for($this->business)->create(['code' => 'TEN', 'value' => '10.00', 'maximum_discount' => '25.00']);

    $order = couponOrder($this->business, $this->tee, details: ['discount' => '20.00']);

    $this->actingAs($this->owner)->post(route('orders.coupon.store', $order), ['coupon_code' => 'ten'])->assertSessionHasNoErrors();

    $order->refresh();

    // 10% of 300 is 30, capped at 25; the manual 20 comes off as well.
    expect($order->coupon_discount)->toBe('25.00')
        ->and($order->total)->toBe('255.00')
        ->and($order->couponRedemptions()->sole()->amount)->toBe('25.00');
});

test('a fixed coupon never takes the total below zero', function (): void {
    Coupon::factory()->for($this->business)->fixed('500.00')->create(['code' => 'BIG']);

    $order = couponOrder($this->business, $this->tee, details: ['discount' => '50.00']);
    $this->actingAs($this->owner)->post(route('orders.coupon.store', $order), ['coupon_code' => 'BIG']);

    expect($order->refresh()->coupon_discount)->toBe('250.00')
        ->and($order->total)->toBe('0.00');
});

test('staff can apply a coupon while creating an order', function (): void {
    Coupon::factory()->for($this->business)->fixed('30.00')->create(['code' => 'THIRTY']);

    $this->actingAs(couponMember($this->business, Role::STAFF))->post(route('orders.store'), [
        'customer' => ['name' => 'Ama', 'phone' => '024 123 4567'],
        'items' => [['product_variation_id' => $this->tee->id, 'quantity' => 3]],
        'payment_method' => 'mobile_money',
        'coupon_code' => 'thirty',
    ])->assertSessionHasNoErrors();

    expect(Order::query()->sole()->total)->toBe('270.00');
});

test('a coupon that cannot be used is refused with the reason', function (array $attributes, string $message): void {
    Coupon::factory()->for($this->business)->create(['code' => 'NOPE', ...$attributes]);
    $order = couponOrder($this->business, $this->tee);

    $this->actingAs($this->owner)
        ->post(route('orders.coupon.store', $order), ['coupon_code' => 'NOPE'])
        ->assertSessionHasErrors(['coupon_code' => $message]);

    expect($order->refresh()->coupon_id)->toBeNull()
        ->and($order->total)->toBe('300.00');
})->with([
    'inactive' => [['status' => 'inactive'], 'That coupon code is not valid.'],
    'expired' => [['expires_at' => now()->subDay()], 'This coupon has expired.'],
    'below the minimum order' => [['minimum_order_amount' => '500.00'], 'This coupon needs an order of at least 500.00.'],
]);

test('an unknown code or another business code is not valid', function (): void {
    Coupon::factory()->create(['code' => 'ELSEWHERE']);
    $order = couponOrder($this->business, $this->tee);

    $this->actingAs($this->owner)
        ->post(route('orders.coupon.store', $order), ['coupon_code' => 'ELSEWHERE'])
        ->assertSessionHasErrors(['coupon_code' => 'That coupon code is not valid.']);
});

test('a limited coupon is reserved by unpaid orders and freed when one is cancelled', function (): void {
    Coupon::factory()->for($this->business)->create(['code' => 'ONLYONE', 'usage_limit' => 1]);
    $first = couponOrder($this->business, $this->tee, '024 111 1111');
    $second = couponOrder($this->business, $this->tee, '024 222 2222');

    $this->actingAs($this->owner)->post(route('orders.coupon.store', $first), ['coupon_code' => 'ONLYONE'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)
        ->post(route('orders.coupon.store', $second), ['coupon_code' => 'ONLYONE'])
        ->assertSessionHasErrors(['coupon_code' => 'This coupon has been fully used.']);

    app(CancelOrder::class)->handle($first);

    $this->actingAs($this->owner)->post(route('orders.coupon.store', $second), ['coupon_code' => 'ONLYONE'])->assertSessionHasNoErrors();

    expect($second->refresh()->coupon_discount)->toBe('30.00');
});

test('a once-per-customer coupon cannot be used twice by the same phone number', function (): void {
    Coupon::factory()->for($this->business)->create(['code' => 'WELCOME', 'usage_limit_per_customer' => 1]);

    $this->actingAs($this->owner)->post(route('orders.coupon.store', couponOrder($this->business, $this->tee)), ['coupon_code' => 'WELCOME']);

    $this->actingAs($this->owner)
        ->post(route('orders.coupon.store', couponOrder($this->business, $this->tee, '0241234567')), ['coupon_code' => 'WELCOME'])
        ->assertSessionHasErrors(['coupon_code' => 'This customer has already used this coupon.']);

    expect(Customer::query()->count())->toBe(1);
});

test('editing items reprices the coupon and refuses to drop below its minimum', function (): void {
    Coupon::factory()->for($this->business)->create(['code' => 'TEN', 'value' => '10.00', 'minimum_order_amount' => '200.00']);
    $order = couponOrder($this->business, $this->tee);
    $this->actingAs($this->owner)->post(route('orders.coupon.store', $order), ['coupon_code' => 'TEN']);

    $this->actingAs($this->owner)
        ->put(route('orders.items.update', $order), ['items' => [['product_variation_id' => $this->tee->id, 'quantity' => 4]]])
        ->assertSessionHasNoErrors();

    expect($order->refresh()->coupon_discount)->toBe('40.00')
        ->and($order->total)->toBe('360.00');

    $this->actingAs($this->owner)
        ->put(route('orders.items.update', $order), ['items' => [['product_variation_id' => $this->tee->id, 'quantity' => 1]]])
        ->assertSessionHasErrors('coupon_code');

    expect($order->refresh()->items()->sole()->quantity)->toBe(4);
});

test('removing a coupon restores the total and frees its use', function (): void {
    $coupon = Coupon::factory()->for($this->business)->create(['code' => 'TEN']);
    $order = couponOrder($this->business, $this->tee);
    $this->actingAs($this->owner)->post(route('orders.coupon.store', $order), ['coupon_code' => 'TEN']);

    $this->actingAs($this->owner)->delete(route('orders.coupon.destroy', $order))->assertSessionHasNoErrors();

    expect($order->refresh()->coupon_id)->toBeNull()
        ->and($order->coupon_discount)->toBe('0.00')
        ->and($order->total)->toBe('300.00')
        ->and($coupon->activeRedemptions()->count())->toBe(0);
});

test('the customer applies a coupon from their order link, but not once it is paid', function (): void {
    Coupon::factory()->for($this->business)->create(['code' => 'TEN']);
    $order = couponOrder($this->business, $this->tee);

    $this->post(route('public-orders.coupon.store', $order->public_token), ['coupon_code' => 'ten'])->assertSessionHasNoErrors();

    expect($order->refresh()->total)->toBe('270.00');

    $this->get(route('public-orders.show', $order->public_token))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('order.coupon_code', 'TEN')
            ->where('order.coupon_discount', '30.00'));

    app(MarkOrderPaid::class)->handle($order);

    $this->delete(route('public-orders.coupon.destroy', $order->public_token))->assertSessionHasErrors('coupon_code');

    expect($order->refresh()->total)->toBe('270.00');
});

test('the coupon page counts uses and the discount given on paid orders', function (): void {
    $coupon = Coupon::factory()->for($this->business)->fixed('30.00')->create(['code' => 'THIRTY']);

    foreach (['024 111 1111', '024 222 2222'] as $phone) {
        $order = couponOrder($this->business, $this->tee, $phone);
        $this->actingAs($this->owner)->post(route('orders.coupon.store', $order), ['coupon_code' => 'THIRTY']);
    }

    app(MarkOrderPaid::class)->handle($order);

    $this->actingAs($this->owner)->get(route('coupons.show', $coupon))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('coupons/show')
            ->where('stats.active_uses', 2)
            ->where('stats.paid_uses', 1)
            ->where('stats.discount_given', '30.00')
            ->has('redemptions.data', 2));
});

test('deleting from the list returns to the same page and search', function (): void {
    $coupon = Coupon::factory()->for($this->business)->create();
    $list = route('coupons.index', ['search' => 'SAVE', 'page' => 2]);

    $this->actingAs($this->owner)
        ->from($list)
        ->delete(route('coupons.destroy', $coupon))
        ->assertRedirect($list);
});

test('a deleted coupon stays on the orders that used it', function (): void {
    $coupon = Coupon::factory()->for($this->business)->create(['code' => 'TEN']);
    $order = couponOrder($this->business, $this->tee);
    $this->actingAs($this->owner)->post(route('orders.coupon.store', $order), ['coupon_code' => 'TEN']);

    $this->actingAs($this->owner)
        ->from(route('coupons.show', $coupon))
        ->delete(route('coupons.destroy', $coupon))
        ->assertRedirect(route('coupons.index'));

    expect($coupon->refresh()->trashed())->toBeTrue()
        ->and($order->refresh()->coupon?->code)->toBe('TEN');
});

test('staff can check a coupon while creating an order and get its rules back', function (): void {
    Coupon::factory()->for($this->business)->create(['code' => 'TEN', 'value' => '10.00', 'maximum_discount' => '25.00', 'minimum_order_amount' => '100.00']);

    $this->actingAs(couponMember($this->business, Role::STAFF))
        ->postJson(route('orders.coupon-check'), ['coupon_code' => ' ten '])
        ->assertOk()
        ->assertJson([
            'code' => 'TEN',
            'type' => 'percentage',
            'value' => '10.00',
            'maximum_discount' => '25.00',
            'minimum_order_amount' => '100.00',
        ]);
});

test('checking a coupon explains why it cannot be used', function (): void {
    Coupon::factory()->for($this->business)->create(['code' => 'OLD', 'expires_at' => now()->subDay()]);

    $this->actingAs($this->owner)
        ->postJson(route('orders.coupon-check'), ['coupon_code' => 'OLD'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['coupon_code' => 'This coupon has expired.']);

    $this->actingAs($this->owner)
        ->postJson(route('orders.coupon-check'), ['coupon_code' => 'MISSING'])
        ->assertJsonValidationErrors(['coupon_code' => 'That coupon code is not valid.']);
});

test('checking a once-per-customer coupon recognises a returning customer by phone', function (): void {
    Coupon::factory()->for($this->business)->create(['code' => 'WELCOME', 'usage_limit_per_customer' => 1]);
    $this->actingAs($this->owner)->post(route('orders.coupon.store', couponOrder($this->business, $this->tee)), ['coupon_code' => 'WELCOME']);

    $this->actingAs($this->owner)
        ->postJson(route('orders.coupon-check'), ['coupon_code' => 'WELCOME', 'customer_phone' => '0241234567'])
        ->assertJsonValidationErrors(['coupon_code' => 'This customer has already used this coupon.']);

    $this->actingAs($this->owner)
        ->postJson(route('orders.coupon-check'), ['coupon_code' => 'WELCOME', 'customer_phone' => '0209999999'])
        ->assertOk();
});
