<?php

declare(strict_types=1);

use App\Enums\BusinessStatus;
use App\Enums\BusinessType;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BusinessInvitationNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    Notification::fake();
});

function superAdmin(): User
{
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    return $admin;
}

/**
 * @return array<string, string>
 */
function onboardingPayload(array $overrides = []): array
{
    return [
        'name' => 'Kofi Threads',
        'type' => BusinessType::Fashion->value,
        'email' => 'hello@kofithreads.com',
        'phone' => '+233240000000',
        'address' => '12 Oxford Street',
        'city' => 'Accra',
        'region' => 'Greater Accra',
        'country' => 'GH',
        'latitude' => 5.5557,
        'longitude' => -0.1826,
        'mapbox_id' => 'dXJuOm1ieGFkcjo0MmE5',
        'currency' => 'GHS',
        'owner_name' => 'Kofi Mensah',
        'owner_email' => 'Kofi@Example.com',
        'owner_phone' => '+233241111111',
        ...$overrides,
    ];
}

test('super-admin onboards a pending business and invites its owner', function (): void {
    $admin = superAdmin();

    $response = $this->actingAs($admin)->post(route('admin.businesses.store'), onboardingPayload());

    $business = Business::query()->sole();
    $invitation = BusinessInvitation::query()->sole();

    $response->assertRedirect(route('admin.businesses.show', $business));

    expect($business->status)->toBe(BusinessStatus::Pending)
        ->and($business->type)->toBe(BusinessType::Fashion)
        ->and($business->latitude)->toBe(5.5557)
        ->and($business->longitude)->toBe(-0.1826)
        ->and($business->mapbox_id)->toBe('dXJuOm1ieGFkcjo0MmE5')
        ->and($business->members)->toBeEmpty()
        ->and($invitation->business_id)->toBe($business->id)
        ->and($invitation->email)->toBe('kofi@example.com')
        ->and($invitation->role)->toBe(Role::BUSINESS_OWNER)
        ->and($invitation->invited_by)->toBe($admin->id)
        ->and($invitation->isPending())->toBeTrue();

    Notification::assertSentOnDemand(
        BusinessInvitationNotification::class,
        fn (BusinessInvitationNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'kofi@example.com'
            && $notifiable->routes['sms'] === '+233241111111'
            && $channels === ['sms', 'mail']
            && $notification->invitation->is($invitation)
            && BusinessInvitation::hashToken($notification->plainToken) === $invitation->token,
    );
});

test('admins can invite an owner with only a phone', function (): void {
    $this->actingAs(superAdmin())
        ->post(route('admin.businesses.store'), onboardingPayload(['owner_email' => null, 'owner_phone' => '024 111 1111']))
        ->assertSessionHasNoErrors();

    $invitation = BusinessInvitation::query()->sole();

    expect($invitation->email)->toBeNull()
        ->and($invitation->phone)->toBe('+233241111111');

    Notification::assertSentOnDemand(
        BusinessInvitationNotification::class,
        fn (BusinessInvitationNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes === ['sms' => '+233241111111']
            && $channels === ['sms'],
    );
});

test('users who are not super-admin cannot onboard businesses', function (): void {
    $owner = User::factory()->create();
    $business = Business::factory()->create();
    $business->members()->attach($owner);
    setPermissionsTeamId($business->id);
    $owner->assignRole(Role::BUSINESS_OWNER);

    $this->actingAs($owner)->get(route('admin.businesses.create'))->assertForbidden();
    $this->actingAs($owner)->post(route('admin.businesses.store'), onboardingPayload())->assertForbidden();

    expect(Business::query()->whereKeyNot($business->id)->exists())->toBeFalse();
    Notification::assertNothingSent();
});

test('guests are sent to login', function (): void {
    $this->get(route('admin.businesses.index'))->assertRedirect(route('login'));
});

test('onboarding requires business and owner details', function (): void {
    $this->actingAs(superAdmin())
        ->post(route('admin.businesses.store'), [])
        ->assertSessionHasErrors(['name', 'type', 'email', 'address', 'city', 'country', 'latitude', 'longitude', 'mapbox_id', 'currency', 'owner_name', 'owner_phone']);

    expect(Business::query()->exists())->toBeFalse();
});

test('onboarding rejects an unknown business type and a taken business email', function (): void {
    Business::factory()->create(['email' => 'hello@kofithreads.com']);

    $this->actingAs(superAdmin())
        ->post(route('admin.businesses.store'), onboardingPayload(['type' => 'casino']))
        ->assertSessionHasErrors(['type', 'email']);
});

test('the logo and cover image can be uploaded while onboarding', function (): void {
    Storage::fake('public');

    $this->actingAs(superAdmin())
        ->post(route('admin.businesses.store'), onboardingPayload([
            'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
            'cover' => UploadedFile::fake()->image('cover.jpg', 1500, 500),
        ]))
        ->assertSessionHasNoErrors();

    $business = Business::query()->sole();

    expect($business->getMedia(Business::LOGO_COLLECTION))->toHaveCount(1)
        ->and($business->getMedia(Business::COVER_COLLECTION))->toHaveCount(1)
        ->and($business->logoUrl('thumb'))->toContain('logo-thumb')
        ->and($business->coverUrl('banner'))->toContain('cover-banner');

    $this->actingAs(superAdmin())->get(route('admin.businesses.show', $business))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('business.logo_url', $business->logoUrl('thumb'))
            ->where('business.cover_url', $business->coverUrl('banner')));
});

test('onboarding rejects images that are not photos or are too large', function (array $overrides, string $field): void {
    Storage::fake('public');

    $this->actingAs(superAdmin())
        ->post(route('admin.businesses.store'), onboardingPayload($overrides))
        ->assertSessionHasErrors($field);

    expect(Business::query()->exists())->toBeFalse();
})->with([
    'svg logo' => [['logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')], 'logo'],
    'pdf cover' => [['cover' => UploadedFile::fake()->create('cover.pdf', 100, 'application/pdf')], 'cover'],
    'cover over 4 MB' => [['cover' => UploadedFile::fake()->image('cover.jpg')->size(5000)], 'cover'],
]);

test('onboarding rejects coordinates outside the valid range', function (): void {
    $this->actingAs(superAdmin())
        ->post(route('admin.businesses.store'), onboardingPayload(['latitude' => 91, 'longitude' => -181]))
        ->assertSessionHasErrors(['latitude', 'longitude']);
});

test('the admin pages render', function (): void {
    $admin = superAdmin();
    $business = Business::factory()->pending()->create();
    BusinessInvitation::factory()->for($business)->create();

    $this->actingAs($admin)->get(route('admin.businesses.index'))
        ->assertInertia(fn (Assert $page): Assert => $page->component('admin/businesses/index')->has('businesses.data', 1));

    $this->actingAs($admin)->get(route('admin.businesses.create'))
        ->assertInertia(fn (Assert $page): Assert => $page->component('admin/businesses/create')->has('businessTypes', count(BusinessType::cases())));

    $this->actingAs($admin)->get(route('admin.businesses.show', $business))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('admin/businesses/show')
            ->where('business.status', 'pending')
            ->has('invitations', 1)
            ->missing('invitations.0.token'));
});

test('resending an invitation issues a new link and kills the old one', function (): void {
    $invitation = BusinessInvitation::factory()->withPlainToken('old-token')->create();

    $this->actingAs(superAdmin())
        ->post(route('admin.businesses.invitations.resend', [$invitation->business, $invitation]))
        ->assertRedirect();

    expect(BusinessInvitation::findByPlainToken('old-token'))->toBeNull();
    Notification::assertSentOnDemandTimes(BusinessInvitationNotification::class, 1);
});

test('an expired invitation can be resent and becomes pending again', function (): void {
    $invitation = BusinessInvitation::factory()->expired()->create();

    $this->actingAs(superAdmin())
        ->post(route('admin.businesses.invitations.resend', [$invitation->business, $invitation]));

    expect($invitation->refresh()->isPending())->toBeTrue();
});

test('accepted or revoked invitations cannot be resent', function (string $state): void {
    $invitation = BusinessInvitation::factory()->{$state}()->create();

    $this->actingAs(superAdmin())
        ->post(route('admin.businesses.invitations.resend', [$invitation->business, $invitation]))
        ->assertConflict();

    Notification::assertNothingSent();
})->with(['accepted', 'revoked']);

test('revoking an invitation stops its link from working', function (): void {
    $invitation = BusinessInvitation::factory()->withPlainToken('the-token')->create();

    $this->actingAs(superAdmin())
        ->delete(route('admin.businesses.invitations.revoke', [$invitation->business, $invitation]))
        ->assertRedirect();

    expect($invitation->refresh()->revoked_at)->not->toBeNull();

    $this->get(route('invitations.show', 'the-token'))
        ->assertInertia(fn (Assert $page): Assert => $page->component('invitations/invalid'));
});

test('an invitation cannot be managed through another business', function (): void {
    $invitation = BusinessInvitation::factory()->create();
    $otherBusiness = Business::factory()->create();

    $this->actingAs(superAdmin())
        ->delete(route('admin.businesses.invitations.revoke', [$otherBusiness, $invitation]))
        ->assertNotFound();

    expect($invitation->refresh()->revoked_at)->toBeNull();
});

test('changing the owner revokes the pending owner invitation and invites the new person', function (): void {
    $oldInvitation = BusinessInvitation::factory()->create(['email' => 'typo@example.com']);

    $this->actingAs(superAdmin())
        ->put(route('admin.businesses.owner.update', $oldInvitation->business), [
            'owner_name' => 'Kofi Mensah',
            'owner_email' => 'kofi@example.com',
            'owner_phone' => '+233241234567',
        ])
        ->assertRedirect();

    $newInvitation = $oldInvitation->business->invitations()->pending()->sole();

    expect($oldInvitation->refresh()->revoked_at)->not->toBeNull()
        ->and($newInvitation->email)->toBe('kofi@example.com')
        ->and($newInvitation->role)->toBe(Role::BUSINESS_OWNER);
});

test('changing the owner needs a phone number but no email', function (): void {
    $business = Business::factory()->pending()->create();

    $this->actingAs(superAdmin())
        ->put(route('admin.businesses.owner.update', $business), ['owner_name' => 'Kofi Mensah', 'owner_email' => 'kofi@example.com'])
        ->assertSessionHasErrors('owner_phone');

    $this->actingAs(superAdmin())
        ->put(route('admin.businesses.owner.update', $business), ['owner_name' => 'Kofi Mensah', 'owner_phone' => '0241234567'])
        ->assertSessionHasNoErrors();

    expect($business->invitations()->pending()->sole()->phone)->toBe('+233241234567');
});

test('resending an admin invite twice within a minute is throttled', function (): void {
    $invitation = BusinessInvitation::factory()->create();
    $admin = superAdmin();

    $this->actingAs($admin)->post(route('admin.businesses.invitations.resend', [$invitation->business, $invitation]))->assertRedirect();
    $this->actingAs($admin)->post(route('admin.businesses.invitations.resend', [$invitation->business, $invitation]))->assertRedirect();

    expect(session('inertia.flash_data.toast'))->toMatchArray(['type' => 'error', 'message' => 'Please wait before resending this invitation.']);
    Notification::assertSentOnDemandTimes(BusinessInvitationNotification::class, 1);
});

test('the invitation sms is worded for owners and staff', function (): void {
    $owner = BusinessInvitation::factory()
        ->for(Business::factory()->pending()->state(['name' => 'Kofi Threads']))
        ->create(['role' => Role::BUSINESS_OWNER]);
    $staff = BusinessInvitation::factory()
        ->for(Business::factory()->state(['name' => 'Kofi Threads']))
        ->for(User::factory()->state(['name' => 'Ama Mensah']), 'inviter')
        ->create(['role' => Role::STAFF]);

    expect((new BusinessInvitationNotification($owner, 'plain-token'))->toSms(new AnonymousNotifiable)->content)
        ->toBe("You've been invited to run Kofi Threads on StalloHub. Open: ".route('invitations.show', 'plain-token'))
        ->and((new BusinessInvitationNotification($staff, 'plain-token'))->toSms(new AnonymousNotifiable)->content)
        ->toBe('Ama Mensah invited you to join Kofi Threads on StalloHub. Open: '.route('invitations.show', 'plain-token'));
});

test('the invitation email escapes the business name', function (): void {
    $invitation = BusinessInvitation::factory()
        ->for(Business::factory()->pending()->state(['name' => '<script>alert(1)</script>']))
        ->create();

    $html = (string) (new BusinessInvitationNotification($invitation, 'plain-token'))
        ->toMail(new AnonymousNotifiable)
        ->render();

    expect($html)->toContain('&lt;script&gt;')
        ->not->toContain('<script>alert(1)</script>')
        ->toContain(route('invitations.show', 'plain-token'));
});

test('onboarding saves a local business phone in international format', function (): void {
    $this->actingAs(superAdmin())
        ->post(route('admin.businesses.store'), onboardingPayload(['phone' => '053-459-7140']))
        ->assertSessionHasNoErrors();

    expect(Business::query()->sole()->phone)->toBe('+233534597140');
});
