<?php

declare(strict_types=1);

use App\Enums\BusinessStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
});

function createBusinessUser(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

function createSuperAdmin(): User
{
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    return $admin;
}

test('guests are redirected to the login page', function (): void {
    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
});

test('super admin receives platform dashboard overview and telemetry', function (): void {
    $admin = createSuperAdmin();
    $this->actingAs($admin);

    $business = Business::factory()->create(['status' => 'active']);
    $order = Order::factory()->for($business)->create([
        'status' => OrderStatus::Confirmed,
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now(),
        'total' => '250.00',
    ]);

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('dashboard')
            ->where('variant', 'platform')
            ->has('overview')
            ->where('overview.revenue.total', '250.00')
            ->where('overview.orders.total', 1)
            ->has('onboardingQueue')
            ->has('paymentHealth')
        );
});

test('super admin onboarding queue includes the business creator contact details', function (): void {
    $admin = createSuperAdmin();
    $this->actingAs($admin);

    $creator = User::factory()->create();
    Business::factory()->create([
        'status' => BusinessStatus::UnderReview,
        'created_by' => $creator->id,
        'submitted_at' => now(),
    ]);

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('onboardingQueue', 1)
            ->where('onboardingQueue.0.creator.phone', $creator->phone)
            ->where('onboardingQueue.0.creator.email', $creator->email)
        );
});

test('business owner receives full business dashboard including payouts and revenue metrics', function (): void {
    $business = Business::factory()->create(['currency' => 'GHS']);
    $owner = createBusinessUser($business, Role::BUSINESS_OWNER);
    $this->actingAs($owner);

    Order::factory()->for($business)->create([
        'status' => OrderStatus::Confirmed,
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now(),
        'total' => '500.00',
    ]);

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('dashboard')
            ->where('variant', 'business')
            ->where('canViewPayments', true)
            ->where('canViewPayouts', true)
            ->has('revenueSummary')
            ->where('revenueSummary.revenue.total', '500.00')
            ->where('revenueSummary.paid_orders.total', 1)
            ->has('pipeline')
            ->has('actionQueue')
            ->has('recentOrders')
            ->has('lowStock')
        );
});

test('the owner payout summary shows held, reported and paid payouts', function (): void {
    configureMoolre();
    config(['services.payouts.commission_percent' => 10]);
    $business = Business::factory()->create(['currency' => 'GHS']);
    $owner = createBusinessUser($business, Role::BUSINESS_OWNER);
    Payment::factory()->for(Order::factory()->for($business)->state(['total' => '200.00']))->successful()
        ->create(['provider' => PaymentProvider::Moolre, 'amount' => '200.00']);
    $payout = fn (App\Enums\OrderPayoutStatus $status, string $net, array $attributes = []) => App\Models\OrderPayout::factory()
        ->for(Payment::factory()->for(Order::factory()->for($business)))
        ->create(['status' => $status, 'net' => $net, ...$attributes]);
    $payout(App\Enums\OrderPayoutStatus::Held, '100.00');
    $payout(App\Enums\OrderPayoutStatus::Releasing, '10.00');
    $payout(App\Enums\OrderPayoutStatus::Disputed, '50.00');
    $payout(App\Enums\OrderPayoutStatus::Paid, '30.00', ['paid_at' => now()]);
    $payout(App\Enums\OrderPayoutStatus::Failed, '5.00');
    $payout(App\Enums\OrderPayoutStatus::Held, '999.00', ['business_id' => Business::factory()->create()->id]);

    $this->actingAs($owner)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page->loadDeferredProps(fn (Assert $reload): Assert => $reload
            ->where('payoutSummary.online_payments_volume', '200.00')
            ->where('payoutSummary.commission', '20.00')
            ->where('payoutSummary.held_amount', '110.00')
            ->where('payoutSummary.disputed_amount', '50.00')
            ->where('payoutSummary.paid_amount', '30.00')
            ->where('payoutSummary.failed_count', 1)
            ->missing('payoutSummary.available_balance')
            ->missing('payoutSummary.fees_estimated')));
});

test('the dashboard commission matches the payout balance to the pesewa', function (): void {
    configureMoolre();
    config(['services.payouts.commission_percent' => 10]);
    $business = Business::factory()->create(['currency' => 'GHS']);
    $owner = createBusinessUser($business, Role::BUSINESS_OWNER);
    Payment::factory()->for(Order::factory()->for($business)->state(['total' => '10.05']))->successful()
        ->create(['provider' => PaymentProvider::Moolre, 'amount' => '10.05']);

    $this->actingAs($owner)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page->loadDeferredProps(fn (Assert $reload): Assert => $reload
            ->where('payoutSummary.commission', '1.01')));
});

test('business admin receives business dashboard without payouts', function (): void {
    $business = Business::factory()->create(['currency' => 'GHS']);
    $admin = createBusinessUser($business, Role::BUSINESS_ADMIN);
    $this->actingAs($admin);

    Order::factory()->for($business)->create([
        'status' => OrderStatus::Confirmed,
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now(),
        'total' => '300.00',
    ]);

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('dashboard')
            ->where('variant', 'business')
            ->where('canViewPayments', true)
            ->where('canViewPayouts', false)
            ->has('revenueSummary')
            ->where('payoutSummary', null)
        );
});

test('staff member receives operations queue and pipeline but no revenue or payout metrics', function (): void {
    $business = Business::factory()->create(['currency' => 'GHS']);
    $staff = createBusinessUser($business, Role::STAFF);
    $this->actingAs($staff);

    Order::factory()->for($business)->create([
        'status' => OrderStatus::Confirmed,
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now(),
        'total' => '150.00',
    ]);

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('dashboard')
            ->where('variant', 'business')
            ->where('canViewPayments', false)
            ->where('canViewPayouts', false)
            ->where('revenueSummary', null)
            ->where('payoutSummary', null)
            ->where('couponPerformance', null)
            ->where('teamActivity', null)
            ->has('pipeline')
            ->has('actionQueue')
            ->has('recentOrders')
            // Staff recent orders must not disclose amounts
            ->where('recentOrders.0.total', null)
        );
});

test('dashboard supports range filtering and respects the requested period', function (): void {
    $business = Business::factory()->create(['currency' => 'GHS']);
    $owner = createBusinessUser($business, Role::BUSINESS_OWNER);
    $this->actingAs($owner);

    // Order from 10 days ago (outside 7d range)
    Order::factory()->for($business)->create([
        'status' => OrderStatus::Confirmed,
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now()->subDays(10),
        'total' => '200.00',
    ]);

    // Order from today (inside 7d range)
    Order::factory()->for($business)->create([
        'status' => OrderStatus::Confirmed,
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now(),
        'total' => '100.00',
    ]);

    $response = $this->get(route('dashboard', ['range' => '7d']));

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('dashboard')
            ->where('range', '7d')
            ->where('revenueSummary.revenue.total', '100.00')
            ->where('revenueSummary.paid_orders.total', 1)
        );
});

test('revenue summary only includes paid non-cancelled orders', function (): void {
    $business = Business::factory()->create(['currency' => 'GHS']);
    $owner = createBusinessUser($business, Role::BUSINESS_OWNER);
    $this->actingAs($owner);

    // Paid & confirmed
    Order::factory()->for($business)->create([
        'status' => OrderStatus::Confirmed,
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now(),
        'total' => '150.00',
    ]);

    // Unpaid pending
    Order::factory()->for($business)->create([
        'status' => OrderStatus::Pending,
        'payment_status' => PaymentStatus::Pending,
        'total' => '200.00',
    ]);

    // Cancelled
    Order::factory()->for($business)->create([
        'status' => OrderStatus::Cancelled,
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now(),
        'total' => '300.00',
    ]);

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('revenueSummary.revenue.total', '150.00')
            ->where('revenueSummary.paid_orders.total', 1)
        );
});

test('low stock alerts only report tracked product variations at or below threshold', function (): void {
    $business = Business::factory()->create();
    $owner = createBusinessUser($business, Role::BUSINESS_OWNER);
    $this->actingAs($owner);

    $trackedProduct = Product::factory()->for($business)->tracked()->create(['status' => true]);
    $trackedProduct->variations()->delete();

    $untrackedProduct = Product::factory()->for($business)->create(['status' => true, 'track_stock' => false]);
    $untrackedProduct->variations()->delete();

    // Low stock variation on tracked product
    $lowVar = ProductVariation::factory()->for($trackedProduct)->create([
        'name' => 'Red',
        'status' => true,
    ]);
    $lowVar->forceFill(['stock_quantity' => 2])->save();

    // Healthy stock variation on tracked product
    $healthyVar = ProductVariation::factory()->for($trackedProduct)->create([
        'name' => 'Blue',
        'status' => true,
    ]);
    $healthyVar->forceFill(['stock_quantity' => 20])->save();

    // Untracked product variation
    $untrackedVar = ProductVariation::factory()->for($untrackedProduct)->create([
        'name' => 'Green',
        'status' => true,
    ]);
    $untrackedVar->forceFill(['stock_quantity' => 0])->save();

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('lowStock', 1)
            ->where('lowStock.0.id', $lowVar->id)
            ->where('lowStock.0.stock_quantity', 2)
        );
});

test('dashboard enforces multi-tenant isolation and never leaks other business data', function (): void {
    $businessA = Business::factory()->create();
    $businessB = Business::factory()->create();

    $ownerA = createBusinessUser($businessA, Role::BUSINESS_OWNER);
    $this->actingAs($ownerA);

    Order::factory()->for($businessA)->create([
        'status' => OrderStatus::Confirmed,
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now(),
        'total' => '100.00',
    ]);

    Order::factory()->for($businessB)->create([
        'status' => OrderStatus::Confirmed,
        'payment_status' => PaymentStatus::Paid,
        'paid_at' => now(),
        'total' => '9999.00',
    ]);

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('revenueSummary.revenue.total', '100.00')
            ->where('revenueSummary.paid_orders.total', 1)
        );
});

test('an active business sees its store link on the dashboard', function (): void {
    $business = Business::factory()->create();
    $this->actingAs(createBusinessUser($business, Role::STAFF));

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('storeUrl', route('storefront.show', $business))
        );
});

test('a business awaiting review gets no store link because its store is not live yet', function (): void {
    $business = Business::factory()->pending()->create();
    $this->actingAs(createBusinessUser($business, Role::BUSINESS_OWNER));

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('storeUrl', null)
        );
});
