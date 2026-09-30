<?php

declare(strict_types=1);

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
});

function hasRoleIn(User $user, Business $business, string $role): bool
{
    setPermissionsTeamId($business->id);

    return $user->unsetRelation('roles')->hasRole($role);
}

test('a new owner sees the activation form', function (): void {
    BusinessInvitation::factory()->withPlainToken('token')->create(['email' => 'kofi@example.com']);

    $this->get(route('invitations.show', 'token'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('invitations/register')
            ->where('invitation.email', 'kofi@example.com'));
});

test('a new owner activates their account and their business goes live', function (): void {
    $invitation = BusinessInvitation::factory()
        ->withPlainToken('token')
        ->create(['email' => 'kofi@example.com', 'phone' => '+233241111111']);

    $this->post(route('invitations.register', 'token'), [
        'name' => 'Kofi Mensah',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('dashboard'));

    $user = User::query()->where('email', 'kofi@example.com')->sole();
    $business = $invitation->business->refresh();

    $this->assertAuthenticatedAs($user);

    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->phone)->toBe('+233241111111')
        ->and($business->status)->toBe(BusinessStatus::Active)
        ->and($business->members->pluck('id')->all())->toBe([$user->id])
        ->and(hasRoleIn($user, $business, Role::BUSINESS_OWNER))->toBeTrue()
        ->and($invitation->refresh()->accepted_at)->not->toBeNull();
});

test('activation does not copy a phone number another account already uses', function (): void {
    User::factory()->create(['phone' => '+233241111111']);
    BusinessInvitation::factory()->withPlainToken('token')->create(['email' => 'kofi@example.com', 'phone' => '+233241111111']);

    $this->post(route('invitations.register', 'token'), [
        'name' => 'Kofi Mensah',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('dashboard'));

    expect(User::query()->where('email', 'kofi@example.com')->value('phone'))->toBeNull();
});

test('activation requires a name and a confirmed password', function (): void {
    BusinessInvitation::factory()->withPlainToken('token')->create();

    $this->post(route('invitations.register', 'token'), ['password' => 'Password123!'])
        ->assertSessionHasErrors(['name', 'password']);

    expect(User::query()->exists())->toBeFalse();
});

test('an existing user is asked to log in first', function (): void {
    User::factory()->create(['email' => 'kofi@example.com']);
    BusinessInvitation::factory()->withPlainToken('token')->create(['email' => 'KOFI@example.com']);

    $this->get(route('invitations.show', 'token'))
        ->assertRedirect(route('login'));

    expect(session('url.intended'))->toBe(route('invitations.show', 'token'));
});

test('an existing user cannot bypass login by registering again', function (): void {
    User::factory()->create(['email' => 'kofi@example.com']);
    BusinessInvitation::factory()->withPlainToken('token')->create(['email' => 'kofi@example.com']);

    $this->post(route('invitations.register', 'token'), [
        'name' => 'Imposter',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('login'));

    $this->assertGuest();
    expect(User::query()->count())->toBe(1);
});

test('an existing user accepts after logging in and keeps their other businesses', function (): void {
    $user = User::factory()->create(['email' => 'kofi@example.com']);
    $existingBusiness = Business::factory()->create();
    $existingBusiness->members()->attach($user);
    $invitation = BusinessInvitation::factory()->withPlainToken('token')->create(['email' => 'kofi@example.com']);

    $this->actingAs($user)->get(route('invitations.show', 'token'))
        ->assertInertia(fn (Assert $page): Assert => $page->component('invitations/accept'));

    $this->actingAs($user)->post(route('invitations.accept', 'token'))
        ->assertRedirect(route('dashboard'));

    expect($user->businesses()->pluck('businesses.id')->sort()->values()->all())
        ->toBe(collect([$existingBusiness->id, $invitation->business_id])->sort()->values()->all())
        ->and(hasRoleIn($user, $invitation->business, Role::BUSINESS_OWNER))->toBeTrue()
        ->and($invitation->business->refresh()->status)->toBe(BusinessStatus::Active);
});

test('a logged-in user cannot open an invitation sent to someone else', function (): void {
    BusinessInvitation::factory()->withPlainToken('token')->create(['email' => 'kofi@example.com']);

    $this->actingAs(User::factory()->create())
        ->get(route('invitations.show', 'token'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('invitations/invalid')
            ->where('message', fn (string $message): bool => str_contains($message, 'kofi@example.com')));
});

test('a logged-in user cannot accept an invitation sent to someone else', function (): void {
    $invitation = BusinessInvitation::factory()->withPlainToken('token')->create(['email' => 'kofi@example.com']);
    $intruder = User::factory()->create();

    $this->actingAs($intruder)->post(route('invitations.accept', 'token'))->assertForbidden();

    expect($invitation->business->members)->toBeEmpty()
        ->and($invitation->refresh()->accepted_at)->toBeNull();
});

test('expired, revoked and used invitations explain why they cannot be accepted', function (string $state, string $expectedMessage): void {
    $invitation = BusinessInvitation::factory()->{$state}()->withPlainToken('token')->create(['email' => 'kofi@example.com']);
    $user = User::factory()->create(['email' => 'kofi@example.com']);

    $this->actingAs($user)->get(route('invitations.show', 'token'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('invitations/invalid')
            ->where('message', $expectedMessage));

    $this->actingAs($user)->post(route('invitations.accept', 'token'))->assertForbidden();

    expect($invitation->business->members)->toBeEmpty();
})->with([
    'expired' => ['expired', 'This invitation has expired. Ask the person who invited you to resend it.'],
    'revoked' => ['revoked', 'This invitation was cancelled. Ask the person who invited you for a new one.'],
    'accepted' => ['accepted', 'This invitation has already been accepted.'],
]);

test('an invitation to a deleted business cannot be opened, accepted or used to register', function (): void {
    $invitation = BusinessInvitation::factory()->withPlainToken('token')->create(['email' => 'kofi@example.com']);
    $invitation->business->delete();

    $this->get(route('invitations.show', 'token'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('invitations/invalid')
            ->where('message', fn (string $message): bool => str_contains($message, 'no longer available')));

    $this->post(route('invitations.register', 'token'), [
        'name' => 'Kofi Mensah',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertForbidden();

    $user = User::factory()->create(['email' => 'kofi@example.com']);

    $this->actingAs($user)->post(route('invitations.accept', 'token'))->assertForbidden();

    expect(User::query()->count())->toBe(1)
        ->and($invitation->refresh()->accepted_at)->toBeNull();
});

test('an unverified user is sent to verify their email and cannot accept yet', function (): void {
    $user = User::factory()->unverified()->create(['email' => 'kofi@example.com']);
    $invitation = BusinessInvitation::factory()->withPlainToken('token')->create(['email' => 'kofi@example.com']);

    $this->actingAs($user)->get(route('invitations.show', 'token'))
        ->assertRedirect(route('verification.notice'));

    expect(session('url.intended'))->toBe(route('invitations.show', 'token'));

    $this->actingAs($user)->post(route('invitations.accept', 'token'))->assertForbidden();
    $this->actingAs($user)->post(route('invitations.pending.accept', $invitation))->assertForbidden();

    expect($invitation->business->members)->toBeEmpty()
        ->and($invitation->refresh()->accepted_at)->toBeNull();
});

test('an unknown token shows the invalid page', function (): void {
    $this->get(route('invitations.show', 'does-not-exist'))
        ->assertInertia(fn (Assert $page): Assert => $page->component('invitations/invalid'));
});

test('an invited user can accept from the dashboard banner', function (): void {
    $user = User::factory()->create(['email' => 'kofi@example.com']);
    $invitation = BusinessInvitation::factory()->create(['email' => 'kofi@example.com']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('pendingInvitations.0.id', $invitation->id));

    $this->actingAs($user)->post(route('invitations.pending.accept', $invitation))
        ->assertRedirect(route('dashboard'));

    expect($invitation->business->members->pluck('id')->all())->toBe([$user->id]);
});

test('the banner accept route refuses invitations for someone else', function (): void {
    $invitation = BusinessInvitation::factory()->create(['email' => 'kofi@example.com']);

    $this->actingAs(User::factory()->create())
        ->post(route('invitations.pending.accept', $invitation))
        ->assertForbidden();

    expect($invitation->business->members)->toBeEmpty();
});

test('accepting a staff invitation does not activate a pending business', function (): void {
    $user = User::factory()->create(['email' => 'ama@example.com']);
    $invitation = BusinessInvitation::factory()->create(['email' => 'ama@example.com', 'role' => Role::STAFF]);

    $this->actingAs($user)->post(route('invitations.pending.accept', $invitation));

    expect($invitation->business->refresh()->status)->toBe(BusinessStatus::Pending)
        ->and(hasRoleIn($user, $invitation->business, Role::STAFF))->toBeTrue();
});
