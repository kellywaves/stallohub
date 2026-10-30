<?php

declare(strict_types=1);

use App\Actions\IssueOneTimeCode;
use App\Actions\SwitchCurrentBusiness;
use App\Enums\OneTimeCodePurpose;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\BusinessUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BusinessInvitationNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    config(['services.arkesel.key' => 'test-key']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);

    $this->business = Business::factory()->create(['name' => 'Qwamtech GH']);
    $this->owner = teamMember($this->business, Role::BUSINESS_OWNER);
});

function teamMember(Business $business, string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

function membershipOf(User $user, Business $business): BusinessUser
{
    return BusinessUser::query()->whereBelongsTo($business)->where('user_id', $user->id)->sole();
}

function rolesIn(User $user, Business $business): array
{
    setPermissionsTeamId($business->id);

    return $user->unsetRelation('roles')->getRoleNames()->all();
}

test('business roles grant the expected permissions', function (string $role, array $granted, array $denied): void {
    $member = teamMember($this->business, $role);
    setPermissionsTeamId($this->business->id);

    foreach ($granted as $permission) {
        expect($member->can($permission))->toBeTrue("{$role} should have {$permission}");
    }

    foreach ($denied as $permission) {
        expect($member->can($permission))->toBeFalse("{$role} should not have {$permission}");
    }
})->with([
    'owner' => [Role::BUSINESS_OWNER, ['members:view', 'members:invite', 'members:update', 'members:remove', 'products:delete', 'orders:create'], []],
    'admin' => [Role::BUSINESS_ADMIN, ['members:view', 'members:invite', 'categories:create', 'orders:delete'], ['members:update', 'members:remove']],
    'staff' => [Role::STAFF, ['products:view', 'orders:view', 'orders:update'], ['members:view', 'members:invite', 'products:create', 'orders:delete']],
]);

test('no business role grants platform permissions', function (string $role): void {
    $member = teamMember($this->business, $role);
    setPermissionsTeamId($this->business->id);

    foreach (collect(Permission::platformPermissions())->flatten() as $permission) {
        expect($member->can($permission))->toBeFalse("{$role} should not have {$permission}");
    }
})->with([Role::BUSINESS_OWNER, Role::BUSINESS_ADMIN, Role::STAFF]);

test('an owner cannot open the platform users and roles pages', function (): void {
    $this->actingAs($this->owner)->get(route('users.index'))->assertForbidden();
    $this->actingAs($this->owner)->get(route('roles.index'))->assertForbidden();
});

test('an owner sees their own business members and open invitations only', function (): void {
    teamMember($this->business, Role::STAFF, ['name' => 'Ama Staff']);
    BusinessInvitation::factory()->for($this->business)->create(['email' => 'new@example.com', 'phone' => '+233241234567', 'role' => Role::STAFF]);

    $otherBusiness = Business::factory()->create();
    teamMember($otherBusiness, Role::STAFF, ['name' => 'Someone Else']);
    BusinessInvitation::factory()->for($otherBusiness)->create();

    $this->actingAs($this->owner)
        ->get(route('team.members.index'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('team/index')
            ->where('business.name', 'Qwamtech GH')
            ->has('members', 2)
            ->where('members.1.name', 'Ama Staff')
            ->where('members.1.can_update', true)
            ->where('members.0.is_you', true)
            ->where('members.0.can_update', false)
            ->has('invitations', 1)
            ->where('invitations.0.email', 'new@example.com')
            ->where('invitations.0.phone', '+233241234567'));
});

test('staff cannot view the team page', function (): void {
    $staff = teamMember($this->business, Role::STAFF);

    $this->actingAs($staff)->get(route('team.members.index'))->assertForbidden();
});

test('a user with no business gets a 404 for the team page', function (): void {
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    $this->actingAs($admin)->get(route('team.members.index'))->assertNotFound();
});

test('owners and admins can invite staff to their business', function (string $inviterRole): void {
    Notification::fake();
    $inviter = $inviterRole === Role::BUSINESS_OWNER ? $this->owner : teamMember($this->business, $inviterRole);

    $this->actingAs($inviter)
        ->post(route('team.invitations.store'), ['name' => 'Ama Owusu', 'email' => 'ama@example.com', 'phone' => '+233241234567', 'role' => Role::STAFF])
        ->assertRedirect();

    $invitation = BusinessInvitation::query()->sole();

    expect($invitation->business_id)->toBe($this->business->id)
        ->and($invitation->role)->toBe(Role::STAFF)
        ->and($invitation->invited_by)->toBe($inviter->id);

    Notification::assertSentOnDemandTimes(BusinessInvitationNotification::class, 1);
})->with([Role::BUSINESS_OWNER, Role::BUSINESS_ADMIN]);

test('staff cannot invite members', function (): void {
    $staff = teamMember($this->business, Role::STAFF);

    $this->actingAs($staff)
        ->post(route('team.invitations.store'), ['name' => 'Ama Owusu', 'phone' => '0241234567', 'role' => Role::STAFF])
        ->assertForbidden();

    expect(BusinessInvitation::query()->exists())->toBeFalse();
});

test('ownership cannot be handed out through a team invitation', function (): void {
    $this->actingAs($this->owner)
        ->post(route('team.invitations.store'), ['name' => 'Ama Owusu', 'phone' => '0241234567', 'role' => Role::BUSINESS_OWNER])
        ->assertSessionHasErrors('role');

    expect(BusinessInvitation::query()->exists())->toBeFalse();
});

test('staff can be invited with only a name and phone', function (): void {
    Event::fake([NotificationSent::class]);

    $this->actingAs($this->owner)
        ->post(route('team.invitations.store'), ['name' => 'Ama Owusu', 'phone' => '024 123 4567', 'role' => Role::STAFF])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $invitation = BusinessInvitation::query()->sole();

    expect($invitation->phone)->toBe('+233241234567')
        ->and($invitation->email)->toBeNull()
        ->and($invitation->name)->toBe('Ama Owusu');

    Http::assertSent(fn (Request $request): bool => $request['recipients'] === ['233241234567']
        && str_starts_with($request['message'], "{$this->owner->name} invited you to join Qwamtech GH on StalloHub. Open: ".url('invitations').'/'));
    Event::assertDispatched(NotificationSent::class, fn (NotificationSent $event): bool => $event->channel === 'sms');
    Event::assertNotDispatched(NotificationSent::class, fn (NotificationSent $event): bool => $event->channel === 'mail');
});

test('an invite with an email is sent by sms and mail', function (): void {
    Event::fake([NotificationSent::class]);

    $this->actingAs($this->owner)
        ->post(route('team.invitations.store'), ['name' => 'Ama Owusu', 'phone' => '0241234567', 'email' => 'Ama@Example.com', 'role' => Role::STAFF])
        ->assertSessionHasNoErrors();

    expect(BusinessInvitation::query()->sole()->email)->toBe('ama@example.com');

    Http::assertSentCount(1);
    Event::assertDispatched(NotificationSent::class, fn (NotificationSent $event): bool => $event->channel === 'sms');
    Event::assertDispatched(NotificationSent::class, fn (NotificationSent $event): bool => $event->channel === 'mail'
        && $event->notifiable->routes['mail'] === 'ama@example.com');
});

test('a team invitation needs a name and a phone number', function (): void {
    $this->actingAs($this->owner)
        ->post(route('team.invitations.store'), ['email' => 'ama@example.com', 'role' => Role::STAFF])
        ->assertSessionHasErrors(['name', 'phone']);

    expect(BusinessInvitation::query()->exists())->toBeFalse();
});

test('inviting a phone that already belongs to a member is rejected', function (): void {
    teamMember($this->business, Role::STAFF, ['phone' => '+233241234567']);

    $this->actingAs($this->owner)
        ->post(route('team.invitations.store'), ['name' => 'Ama Owusu', 'phone' => '024 123 4567', 'role' => Role::STAFF])
        ->assertSessionHasErrors(['phone' => 'This person is already a member of your business.']);

    expect(BusinessInvitation::query()->exists())->toBeFalse();
});

test('inviting the same phone again replaces the earlier invitation', function (): void {
    $earlier = BusinessInvitation::factory()->for($this->business)->create(['phone' => '+233241234567', 'role' => Role::STAFF]);

    $this->actingAs($this->owner)
        ->post(route('team.invitations.store'), ['name' => 'Ama Owusu', 'phone' => '0241234567', 'role' => Role::STAFF])
        ->assertSessionHasNoErrors();

    expect($earlier->refresh()->revoked_at)->not->toBeNull()
        ->and($this->business->invitations()->pending()->count())->toBe(1);
});

test('an owner changes a member role within this business only', function (): void {
    $staff = teamMember($this->business, Role::STAFF);
    $otherBusiness = Business::factory()->create();
    $otherBusiness->members()->attach($staff);
    setPermissionsTeamId($otherBusiness->id);
    $staff->assignRole(Role::STAFF);

    $this->actingAs($this->owner)
        ->put(route('team.members.update', membershipOf($staff, $this->business)), ['role' => Role::BUSINESS_ADMIN])
        ->assertRedirect();

    expect(rolesIn($staff, $this->business))->toBe([Role::BUSINESS_ADMIN])
        ->and(rolesIn($staff, $otherBusiness))->toBe([Role::STAFF]);
});

test('admins cannot change roles', function (): void {
    $admin = teamMember($this->business, Role::BUSINESS_ADMIN);
    $staff = teamMember($this->business, Role::STAFF);

    $this->actingAs($admin)
        ->put(route('team.members.update', membershipOf($staff, $this->business)), ['role' => Role::BUSINESS_ADMIN])
        ->assertForbidden();

    expect(rolesIn($staff, $this->business))->toBe([Role::STAFF]);
});

test('owners and yourself cannot be changed or removed', function (): void {
    $coOwner = teamMember($this->business, Role::BUSINESS_OWNER);

    $this->actingAs($this->owner)
        ->put(route('team.members.update', membershipOf($coOwner, $this->business)), ['role' => Role::STAFF])
        ->assertForbidden();
    $this->actingAs($this->owner)
        ->delete(route('team.members.destroy', membershipOf($coOwner, $this->business)))
        ->assertForbidden();
    $this->actingAs($this->owner)
        ->delete(route('team.members.destroy', membershipOf($this->owner, $this->business)))
        ->assertForbidden();

    expect($this->business->members()->count())->toBe(2);
});

test('an owner removes a member and their roles in this business', function (): void {
    $staff = teamMember($this->business, Role::STAFF);

    $this->actingAs($this->owner)
        ->delete(route('team.members.destroy', membershipOf($staff, $this->business)))
        ->assertRedirect();

    expect($this->business->members()->whereKey($staff->id)->exists())->toBeFalse()
        ->and(rolesIn($staff, $this->business))->toBe([]);
});

test('members and invitations of another business answer 404', function (): void {
    $otherBusiness = Business::factory()->create();
    $outsider = teamMember($otherBusiness, Role::STAFF);
    $foreignInvitation = BusinessInvitation::factory()->for($otherBusiness)->create();

    $this->actingAs($this->owner)
        ->put(route('team.members.update', membershipOf($outsider, $otherBusiness)), ['role' => Role::BUSINESS_ADMIN])
        ->assertNotFound();
    $this->actingAs($this->owner)
        ->delete(route('team.members.destroy', membershipOf($outsider, $otherBusiness)))
        ->assertNotFound();
    $this->actingAs($this->owner)
        ->delete(route('team.invitations.destroy', $foreignInvitation))
        ->assertNotFound();
    $this->actingAs($this->owner)
        ->post(route('team.invitations.resend', $foreignInvitation))
        ->assertNotFound();

    expect(rolesIn($outsider, $otherBusiness))->toBe([Role::STAFF])
        ->and($foreignInvitation->refresh()->revoked_at)->toBeNull();
});

test('an owner can resend and revoke their business invitations', function (): void {
    $invitation = BusinessInvitation::factory()->for($this->business)->withPlainToken('old')->create(['role' => Role::STAFF]);

    $this->actingAs($this->owner)->post(route('team.invitations.resend', $invitation))->assertRedirect();

    expect(BusinessInvitation::findByPlainToken('old'))->toBeNull();

    $this->actingAs($this->owner)->delete(route('team.invitations.destroy', $invitation))->assertRedirect();

    expect($invitation->refresh()->revoked_at)->not->toBeNull();
});

test('resending an invite twice within a minute is throttled', function (): void {
    $invitation = BusinessInvitation::factory()->for($this->business)->create(['role' => Role::STAFF]);

    $this->actingAs($this->owner)->post(route('team.invitations.resend', $invitation))->assertRedirect();

    $tokenAfterFirstResend = $invitation->refresh()->token;

    $this->actingAs($this->owner)->post(route('team.invitations.resend', $invitation))->assertRedirect();

    expect(session('inertia.flash_data.toast'))->toMatchArray(['type' => 'error', 'message' => 'Please wait before resending this invitation.'])
        ->and($invitation->refresh()->token)->toBe($tokenAfterFirstResend);

    $this->travel(61)->seconds();

    $this->actingAs($this->owner)->post(route('team.invitations.resend', $invitation))->assertRedirect();

    expect(session('inertia.flash_data.toast.type'))->toBe('success')
        ->and($invitation->refresh()->token)->not->toBe($tokenAfterFirstResend);
});

test('resending an invite does not block the invitee\'s login code', function (): void {
    $invitation = BusinessInvitation::factory()->for($this->business)->create(['phone' => '+233241234567', 'role' => Role::STAFF]);

    $this->actingAs($this->owner)->post(route('team.invitations.resend', $invitation))->assertRedirect();

    app(IssueOneTimeCode::class)->handle('+233241234567', OneTimeCodePurpose::Login, '10.0.0.1');

    Http::assertSentCount(2);
});

test('the team page follows the business the member switched to', function (): void {
    $secondBusiness = Business::factory()->create(['name' => 'Kelly Foods']);
    $secondBusiness->members()->attach($this->owner);
    setPermissionsTeamId($secondBusiness->id);
    $this->owner->assignRole(Role::BUSINESS_OWNER);

    $this->actingAs($this->owner)
        ->withSession([SwitchCurrentBusiness::SESSION_KEY => $secondBusiness->id])
        ->get(route('team.members.index'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('business.name', 'Kelly Foods'));
});
