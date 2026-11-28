<?php

declare(strict_types=1);

use App\Actions\StartBusinessApplication;
use App\Enums\BusinessStatus;
use App\Enums\BusinessType;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BusinessApplicationReceived;
use App\Notifications\BusinessApplicationSubmitted;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    Notification::fake();
    configureMoolre(['enabled' => false]);

    $this->merchant = User::factory()->create(['name' => 'Ama Mensah', 'email' => 'ama@example.com']);
});

/**
 * @return array<string, mixed>
 */
function applicationDetails(array $overrides = []): array
{
    return [
        'name' => 'Ama Styles',
        'type' => BusinessType::Fashion->value,
        'email' => 'hello@amastyles.com',
        'phone' => '+233240000000',
        'address' => '12 Oxford Street',
        'city' => 'Accra',
        'region' => 'Greater Accra',
        'country' => 'GH',
        'latitude' => 5.5557,
        'longitude' => -0.1826,
        'mapbox_id' => 'dXJuOm1ieGFkcjo0MmE5',
        'currency' => 'GHS',
        ...$overrides,
    ];
}

/**
 * Walks a merchant through every step up to (not including) submitting.
 */
function completeApplication(User $merchant): Business
{
    test()->actingAs($merchant)->post(route('onboarding.start'), ['name' => 'Ama Styles', 'type' => 'fashion']);
    test()->actingAs($merchant)->put(route('onboarding.details.update'), applicationDetails());
    test()->actingAs($merchant)->put(route('onboarding.storefront.update'), ['slug' => 'ama-styles', 'description' => 'Handmade dresses from Accra.']);
    test()->actingAs($merchant)->post(route('onboarding.products.store'), ['product_name' => 'Kente Dress', 'product_price' => '250.00']);

    return Business::query()->where('created_by', $merchant->id)->sole();
}

function superAdminUser(): User
{
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    return $admin;
}

test('a merchant without a business is sent from the dashboard to the onboarding wizard', function (): void {
    $this->actingAs($this->merchant)->get(route('dashboard'))->assertRedirect(route('onboarding.show'));

    $this->actingAs($this->merchant)->get(route('onboarding.show'))
        ->assertInertia(fn (Assert $page): Assert => $page->component('onboarding/start'));
});

test('invited users and super-admins are not sent to the wizard', function (): void {
    BusinessInvitation::factory()->create(['email' => 'ama@example.com']);

    $this->actingAs($this->merchant)->get(route('dashboard'))->assertOk();
    $this->actingAs(superAdminUser())->get(route('dashboard'))->assertOk();
});

test('creating a business saves a draft owned by the merchant', function (): void {
    $this->actingAs($this->merchant)
        ->post(route('onboarding.start'), ['name' => 'Ama Styles', 'type' => 'fashion'])
        ->assertRedirect(route('onboarding.details.edit'));

    $business = Business::query()->sole();

    expect($business->status)->toBe(BusinessStatus::Draft)
        ->and($business->created_by)->toBe($this->merchant->id)
        ->and($business->email)->toBeNull()
        ->and($business->members->pluck('id')->all())->toBe([$this->merchant->id])
        ->and(session('current_business_id'))->toBe($business->id);

    setPermissionsTeamId($business->id);
    expect($this->merchant->fresh()->hasRole(Role::BUSINESS_OWNER))->toBeTrue();

    // A draft sends the merchant back to finish it.
    $this->actingAs($this->merchant)->get(route('dashboard'))->assertRedirect(route('onboarding.show'));
    $this->actingAs($this->merchant)->get(route('onboarding.show'))->assertRedirect(route('onboarding.details.edit'));
});

test('a merchant can only have one application in progress', function (): void {
    $this->actingAs($this->merchant)->post(route('onboarding.start'), ['name' => 'Ama Styles', 'type' => 'fashion']);

    $this->actingAs($this->merchant)
        ->post(route('onboarding.start'), ['name' => 'Second Shop', 'type' => 'fashion'])
        ->assertSessionHasErrors(['name' => 'You already have a business application in progress.']);

    expect(Business::query()->count())->toBe(1);
});

test('a complete application is submitted for review and the team and merchant are emailed', function (): void {
    $admin = superAdminUser();
    $business = completeApplication($this->merchant);

    expect($business->slug)->toBe('ama-styles')
        ->and($business->phone)->toBe('+233240000000')
        ->and($business->products()->sole()->category->name)->toBe('General');

    $this->actingAs($this->merchant)->get(route('onboarding.review'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('onboarding/review')
            ->where('checklist.complete', true)
            ->where('checklist.payment_required', false));

    $this->actingAs($this->merchant)->post(route('onboarding.submit'))->assertRedirect(route('onboarding.review'));

    expect($business->refresh()->status)->toBe(BusinessStatus::UnderReview)
        ->and($business->submitted_at)->not->toBeNull();

    Notification::assertSentTo($admin, BusinessApplicationSubmitted::class, fn ($notification): bool => $notification->business->is($business));
    Notification::assertSentTo($this->merchant, BusinessApplicationReceived::class);
});

test('an incomplete application cannot be submitted', function (): void {
    $this->actingAs($this->merchant)->post(route('onboarding.start'), ['name' => 'Ama Styles', 'type' => 'fashion']);

    $this->actingAs($this->merchant)->post(route('onboarding.submit'));

    expect(Business::query()->sole()->status)->toBe(BusinessStatus::Draft)
        ->and(session('inertia.flash_data.toast'))->toBe(['type' => 'error', 'message' => 'Finish every step before submitting your application.']);

    Notification::assertNothingSent();
});

test('the store link must be free, valid and not reserved', function (string $slug, string $message): void {
    Business::factory()->create(['name' => 'Kofi Threads']);
    $this->actingAs($this->merchant)->post(route('onboarding.start'), ['name' => 'Ama Styles', 'type' => 'fashion']);

    $this->actingAs($this->merchant)
        ->put(route('onboarding.storefront.update'), ['slug' => $slug, 'description' => 'Dresses'])
        ->assertSessionHasErrors(['slug' => $message]);
})->with([
    'taken' => ['kofi-threads', 'That link is already taken. Try another one.'],
    'reserved' => ['admin', 'That link is reserved. Try another one.'],
    'invalid characters' => ['ama_styles!', 'Use lowercase letters, numbers and single dashes, e.g. kofi-threads.'],
]);

test('a payout account is required while online payments are switched on', function (): void {
    configureMoolre();
    $business = completeApplication($this->merchant);

    $this->actingAs($this->merchant)->post(route('onboarding.submit'));
    expect($business->refresh()->status)->toBe(BusinessStatus::Draft);

    $this->actingAs($this->merchant)
        ->put(route('onboarding.payment.update'), ['payout_method' => 'mobile_money', 'network' => 'mtn', 'account_number' => '0241234567', 'account_name' => 'Ama Mensah'])
        ->assertRedirect(route('onboarding.review'));

    $this->actingAs($this->merchant)->post(route('onboarding.submit'));

    expect($business->refresh()->status)->toBe(BusinessStatus::UnderReview)
        ->and($business->payout_account_name)->toBe('Ama Mensah');
});

test('while under review the store stays closed but the catalogue can be managed', function (): void {
    $business = completeApplication($this->merchant);
    $this->actingAs($this->merchant)->post(route('onboarding.submit'));

    $this->get(route('storefront.show', $business))->assertNotFound();
    $this->get(route('shops.index'))->assertInertia(fn (Assert $page): Assert => $page->has('shops', 0));

    $this->actingAs($this->merchant)->get(route('dashboard'))->assertOk();
    $this->actingAs($this->merchant)->get(route('products.index'))->assertOk();

    $this->actingAs($this->merchant)
        ->post(route('orders.store'), [
            'customer' => ['name' => 'Kwame', 'phone' => '0241112222'],
            'items' => [['product_variation_id' => $business->products()->sole()->variations()->sole()->id, 'quantity' => 1]],
            'payment_method' => 'cash',
        ]);

    expect($business->orders()->count())->toBe(0)
        ->and(session('inertia.flash_data.toast'))->toBe(['type' => 'error', 'message' => 'Your business can take orders once it has been approved.']);

    // The application is with the reviewers, so its steps are locked.
    $this->actingAs($this->merchant)->get(route('onboarding.details.edit'))->assertRedirect(route('onboarding.review'));
    $this->actingAs($this->merchant)->put(route('onboarding.storefront.update'), ['slug' => 'new-link', 'description' => 'x'])->assertRedirect(route('onboarding.review'));

    expect($business->refresh()->slug)->toBe('ama-styles');
});

test('a merchant asked for changes can edit and resubmit', function (): void {
    $business = completeApplication($this->merchant);
    $this->actingAs($this->merchant)->post(route('onboarding.submit'));
    $business->refresh()->update(['status' => BusinessStatus::ChangesRequested, 'review_note' => 'Please add a clearer description.']);

    $this->actingAs($this->merchant)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('auth.current_business.status', 'changes_requested')
            ->where('auth.current_business.review_note', 'Please add a clearer description.'));

    $this->actingAs($this->merchant)
        ->put(route('onboarding.storefront.update'), ['slug' => 'ama-styles', 'description' => 'Handmade kente dresses, delivered across Accra.'])
        ->assertRedirect(route('onboarding.payment.edit'));

    $this->actingAs($this->merchant)->post(route('onboarding.submit'));

    expect($business->refresh()->status)->toBe(BusinessStatus::UnderReview)
        ->and($business->description)->toBe('Handmade kente dresses, delivered across Accra.')
        ->and($business->review_note)->toBeNull();
});

test('a rejected merchant can start a new application', function (): void {
    $rejected = completeApplication($this->merchant);
    $rejected->update(['status' => BusinessStatus::Rejected, 'review_note' => 'We could not verify this business.']);

    $this->actingAs($this->merchant)->get(route('onboarding.show'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('onboarding/start')
            ->where('rejected.review_note', 'We could not verify this business.'));

    $this->actingAs($this->merchant)
        ->post(route('onboarding.start'), ['name' => 'Ama Styles Two', 'type' => 'fashion'])
        ->assertRedirect(route('onboarding.details.edit'));

    expect(Business::query()->where('created_by', $this->merchant->id)->where('status', BusinessStatus::Draft)->count())->toBe(1);
});

test('the onboarding pages need a verified account', function (): void {
    $this->get(route('onboarding.show'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('onboarding.show'))
        ->assertRedirect(route('phone-verification.show'));
});

test('an applicant without email is notified by sms when the application is received', function (): void {
    $merchant = User::factory()->withoutEmail()->create();
    $business = completeApplication($merchant);

    $this->actingAs($merchant)->post(route('onboarding.submit'))->assertRedirect(route('onboarding.review'));

    Notification::assertSentTo($merchant, BusinessApplicationReceived::class, fn (BusinessApplicationReceived $notification, array $channels): bool => $channels === ['sms']
        && $notification->toSms($merchant)->content === "We've received your StalloHub application for {$business->name}. We'll text you once it's reviewed. Monthly fee once live: GHS 50 by mobile money to 0592348450 (Osei Junior Kyeremeh), reference: {$business->name}.");
});

test('an applicant with email gets both sms and mail when the application is received', function (): void {
    completeApplication($this->merchant);

    $this->actingAs($this->merchant)->post(route('onboarding.submit'));

    Notification::assertSentTo($this->merchant, BusinessApplicationReceived::class, fn ($notification, array $channels): bool => $channels === ['sms', 'mail']);
});

test('super admins are turned away from every onboarding page', function (string $method, string $route): void {
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    $this->actingAs($admin)->call($method, route($route), ['name' => 'Admin Shop', 'type' => 'fashion'])
        ->assertRedirect(route('dashboard'));

    expect(Business::query()->count())->toBe(0)
        ->and(session('inertia.flash_data.toast'))->toMatchArray(['type' => 'error']);
})->with([
    'start page' => ['GET', 'onboarding.show'],
    'starting an application' => ['POST', 'onboarding.start'],
    'details' => ['GET', 'onboarding.details.edit'],
    'review' => ['GET', 'onboarding.review'],
]);

test('a super admin can never start a business application, whatever calls it', function (): void {
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    expect(fn () => app(StartBusinessApplication::class)->handle($admin, ['name' => 'Admin Shop', 'type' => 'fashion']))
        ->toThrow(AuthorizationException::class);

    expect(Business::query()->count())->toBe(0);
});

test('the application saves a local business phone in international format', function (): void {
    $this->actingAs($this->merchant)->post(route('onboarding.start'), ['name' => 'Ama Styles', 'type' => 'fashion']);

    $this->actingAs($this->merchant)
        ->put(route('onboarding.details.update'), applicationDetails(['phone' => '0534597140']))
        ->assertSessionHasNoErrors();

    expect(Business::query()->sole()->phone)->toBe('+233534597140');
});
