<?php

declare(strict_types=1);

use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);

    $this->business = Business::factory()->create(['country' => 'GH']);
    $this->owner = customerMember($this->business, Role::BUSINESS_OWNER);
});

function customerMember(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

test('phone numbers are stored in one international format', function (string $typed): void {
    $this->actingAs($this->owner)
        ->post(route('customers.store'), ['name' => 'Ama Mensah', 'phone' => $typed])
        ->assertSessionHasNoErrors();

    expect(Customer::query()->sole()->phone)->toBe('+233241234567');
})->with(['024 123 4567', '0241234567', '+233 24 123 4567', '233241234567', '00233241234567']);

test('a typed address is rejected unless it comes from a Mapbox result', function (): void {
    $this->actingAs($this->owner)
        ->post(route('customers.store'), ['name' => 'Ama Mensah', 'phone' => '0241234567', 'address' => '12 Oxford St'])
        ->assertSessionHasErrors(['mapbox_id']);

    $this->actingAs($this->owner)
        ->post(route('customers.store'), [
            'name' => 'Ama Mensah',
            'phone' => '0241234567',
            'address' => '12 Oxford St',
            'latitude' => 5.5557,
            'longitude' => -0.1826,
            'mapbox_id' => 'dXJuOm1ieGFkcjo0MmE5',
        ])
        ->assertSessionHasNoErrors();

    expect(Customer::query()->sole()->latitude)->toBe(5.5557);
});

test('a phone number is unique within the business, in any format', function (): void {
    Customer::factory()->for($this->business)->create(['phone' => '+233241234567']);

    $this->actingAs($this->owner)
        ->post(route('customers.store'), ['name' => 'Someone', 'phone' => '024-123-4567'])
        ->assertSessionHasErrors(['phone' => 'Another customer already uses this phone number.']);
});

test('the same phone may belong to a customer of another business', function (): void {
    Customer::factory()->create(['phone' => '+233241234567']);

    $this->actingAs($this->owner)
        ->post(route('customers.store'), ['name' => 'Ama', 'phone' => '0241234567'])
        ->assertSessionHasNoErrors();
});

test('adding a deleted customer again restores them with their orders', function (): void {
    $customer = Customer::factory()->for($this->business)->create(['phone' => '+233241234567']);
    Order::factory()->for($this->business)->for($customer)->create();
    $customer->delete();

    $this->actingAs($this->owner)
        ->post(route('customers.store'), ['name' => 'Ama Returned', 'phone' => '0241234567'])
        ->assertRedirect(route('customers.show', $customer));

    expect($customer->refresh()->trashed())->toBeFalse()
        ->and($customer->name)->toBe('Ama Returned')
        ->and($customer->orders()->count())->toBe(1);
});

test('customers can be searched by name or phone within the business', function (): void {
    Customer::factory()->for($this->business)->create(['name' => 'Ama Mensah', 'phone' => '+233241234567', 'email' => null, 'city' => 'Accra']);
    Customer::factory()->for($this->business)->create(['name' => 'Kofi Boateng', 'phone' => '+233209999999', 'email' => null, 'city' => 'Kumasi']);
    Customer::factory()->create(['name' => 'Ama Elsewhere']);

    $this->actingAs($this->owner)->get(route('customers.index', ['search' => 'Ama']))
        ->assertInertia(fn (Assert $page): Assert => $page->component('customers/index')->has('customers.data', 1));

    $this->actingAs($this->owner)->get(route('customers.index', ['search' => '20999']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('customers.data.0.name', 'Kofi Boateng'));
});

test('the customer page shows their orders and what they have paid', function (): void {
    $customer = Customer::factory()->for($this->business)->create();
    Order::factory()->for($this->business)->for($customer)->paid()->create(['total' => '120.50']);
    Order::factory()->for($this->business)->for($customer)->create(['total' => '80.00']);

    $this->actingAs($this->owner)->get(route('customers.show', $customer))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('customers/show')
            ->has('orders', 2)
            ->where('stats.orders_count', 2)
            ->where('stats.total_paid', '120.50'));
});

test('staff can view and add customers but not edit or delete them', function (): void {
    $staff = customerMember($this->business, Role::STAFF);
    $customer = Customer::factory()->for($this->business)->create();

    $this->actingAs($staff)->get(route('customers.index'))->assertOk();
    $this->actingAs($staff)->post(route('customers.store'), ['name' => 'New', 'phone' => '0551234567'])->assertRedirect();
    $this->actingAs($staff)->put(route('customers.update', $customer), ['name' => 'X', 'phone' => '0551234568'])->assertForbidden();
    $this->actingAs($staff)->delete(route('customers.destroy', $customer))->assertForbidden();
});

test('another business customer answers 404', function (): void {
    $foreign = Customer::factory()->create();

    $this->actingAs($this->owner)->get(route('customers.show', $foreign))->assertNotFound();
    $this->actingAs($this->owner)->put(route('customers.update', $foreign), ['name' => 'X', 'phone' => '0241111111'])->assertNotFound();
    $this->actingAs($this->owner)->delete(route('customers.destroy', $foreign))->assertNotFound();
});

test('deleting a customer keeps their orders', function (): void {
    $customer = Customer::factory()->for($this->business)->create();
    $order = Order::factory()->for($this->business)->for($customer)->create(['payment_status' => PaymentStatus::Pending]);

    $this->actingAs($this->owner)->delete(route('customers.destroy', $customer))->assertRedirect(route('customers.index'));

    expect($order->refresh()->customer->name)->toBe($customer->name);
});

test('a customer can be opted out of promotional texts and back in', function (): void {
    $customer = Customer::factory()->for($this->business)->create(['name' => 'Ama', 'phone' => '+233241111111']);

    $this->actingAs($this->owner)
        ->put(route('customers.update', $customer), ['name' => 'Ama', 'phone' => '0241111111', 'receives_promotions' => '0'])
        ->assertSessionHasNoErrors();

    expect($customer->refresh()->sms_opted_out_at)->not->toBeNull()
        ->and(Customer::query()->receivesPromotions()->exists())->toBeFalse();

    $this->actingAs($this->owner)->get(route('customers.show', $customer))
        ->assertInertia(fn (Assert $page): Assert => $page->where('customer.receives_promotions', false));

    $this->actingAs($this->owner)
        ->put(route('customers.update', $customer), ['name' => 'Ama', 'phone' => '0241111111', 'receives_promotions' => '1'])
        ->assertSessionHasNoErrors();

    expect($customer->refresh()->sms_opted_out_at)->toBeNull();
});

test('saving a customer without the promotions switch keeps their choice', function (): void {
    $customer = Customer::factory()->for($this->business)->create(['phone' => '+233241111111', 'sms_opted_out_at' => now()]);

    $this->actingAs($this->owner)
        ->put(route('customers.update', $customer), ['name' => 'Ama', 'phone' => '0241111111'])
        ->assertSessionHasNoErrors();

    expect($customer->refresh()->sms_opted_out_at)->not->toBeNull();
});
