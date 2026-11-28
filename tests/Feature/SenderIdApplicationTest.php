<?php

declare(strict_types=1);

use App\Enums\SenderIdStatus;
use App\Models\Business;
use App\Models\Role;
use App\Models\SenderIdApplication;
use App\Models\User;
use App\Notifications\SenderIdReviewed;
use Database\Seeders\RoleSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    Notification::fake();

    $this->business = Business::factory()->create(['name' => 'Kofi Kicks', 'phone' => '+233241234567']);
    $this->owner = senderIdMember($this->business, Role::BUSINESS_OWNER);

    $this->admin = User::factory()->create();
    setPermissionsTeamId(null);
    $this->admin->assignRole(Role::SUPER_ADMIN);
});

function senderIdMember(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

function senderIdApplication(Business $business, string $senderId, SenderIdStatus $status): SenderIdApplication
{
    return SenderIdApplication::factory()->for($business)->create(['sender_id' => $senderId, 'status' => $status]);
}

test('an owner applies for a sender id', function (): void {
    $this->actingAs($this->owner)
        ->post(route('sender-id.store'), ['sender_id' => 'KofiKicks', 'purpose' => 'Sales and restock news for our customers'])
        ->assertRedirect(route('sender-id.edit'))
        ->assertSessionHasNoErrors();

    $application = SenderIdApplication::query()->sole();

    expect($application->business_id)->toBe($this->business->id)
        ->and($application->sender_id)->toBe('KofiKicks')
        ->and($application->status)->toBe(SenderIdStatus::Pending)
        ->and($application->purpose)->toBe('Sales and restock news for our customers');
});

test('the sender id is validated', function (string $senderId, string $message): void {
    $this->actingAs($this->owner)
        ->post(route('sender-id.store'), ['sender_id' => $senderId, 'purpose' => 'Promotions'])
        ->assertSessionHasErrors(['sender_id' => $message]);

    expect(SenderIdApplication::query()->exists())->toBeFalse();
})->with([
    'too short' => ['ab', 'The sender id field must be at least 3 characters.'],
    'too long' => ['TwelveChars1', 'The sender id field must not be greater than 11 characters.'],
    'a symbol' => ['Kofi-Kicks', 'Use only letters, numbers and spaces, with at least one letter.'],
    'no letter' => ['12345', 'Use only letters, numbers and spaces, with at least one letter.'],
]);

test('a second application while one is pending is refused', function (): void {
    senderIdApplication($this->business, 'KofiKicks', SenderIdStatus::Pending);

    $this->actingAs($this->owner)
        ->post(route('sender-id.store'), ['sender_id' => 'KofiShoes', 'purpose' => 'Promotions'])
        ->assertSessionHasErrors(['sender_id' => 'You already have a sender ID waiting for review.']);
});

test('a sender id another business has is refused, ignoring case', function (): void {
    senderIdApplication(Business::factory()->create(), 'KofiKicks', SenderIdStatus::Approved);

    $this->actingAs($this->owner)
        ->post(route('sender-id.store'), ['sender_id' => 'KOFIKICKS', 'purpose' => 'Promotions'])
        ->assertSessionHasErrors(['sender_id' => 'This sender ID is already taken.']);
});

test('staff cannot apply for a sender id', function (): void {
    $staff = senderIdMember($this->business, Role::STAFF);

    $this->actingAs($staff)
        ->post(route('sender-id.store'), ['sender_id' => 'KofiKicks', 'purpose' => 'Promotions'])
        ->assertForbidden();
});

test('approving makes it the business sender id, retires the old one and texts the business', function (): void {
    $old = senderIdApplication($this->business, 'OldName', SenderIdStatus::Approved);
    $new = senderIdApplication($this->business, 'NewName', SenderIdStatus::Pending);

    $this->actingAs($this->admin)
        ->patch(route('admin.sender-ids.update', $new), ['decision' => 'approve'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($new->refresh()->status)->toBe(SenderIdStatus::Approved)
        ->and($new->reviewed_by)->toBe($this->admin->id)
        ->and($old->refresh()->status)->toBe(SenderIdStatus::Retired)
        ->and($this->business->refresh()->approvedSenderId())->toBe('NewName');

    Notification::assertSentTo(
        new AnonymousNotifiable,
        SenderIdReviewed::class,
        fn (SenderIdReviewed $notification, array $channels, AnonymousNotifiable $notifiable): bool => str_contains($notification->toSms($notifiable)->content, 'NewName is approved'),
    );
});

test('approving a sender id another business got approved first is refused', function (): void {
    senderIdApplication(Business::factory()->create(), 'KofiKicks', SenderIdStatus::Approved);
    $application = senderIdApplication($this->business, 'kofikicks', SenderIdStatus::Pending);

    $this->actingAs($this->admin)
        ->patch(route('admin.sender-ids.update', $application), ['decision' => 'approve'])
        ->assertSessionHasErrors(['decision' => 'Another business already uses this sender ID.']);

    expect($application->refresh()->status)->toBe(SenderIdStatus::Pending);
});

test('rejecting keeps the old approved sender id and texts the note', function (): void {
    senderIdApplication($this->business, 'OldName', SenderIdStatus::Approved);
    $application = senderIdApplication($this->business, 'NewName', SenderIdStatus::Pending);

    $this->actingAs($this->admin)
        ->patch(route('admin.sender-ids.update', $application), ['decision' => 'reject', 'note' => 'Looks like a bank name'])
        ->assertSessionHasNoErrors();

    expect($application->refresh()->status)->toBe(SenderIdStatus::Rejected)
        ->and($application->review_note)->toBe('Looks like a bank name')
        ->and($this->business->refresh()->approvedSenderId())->toBe('OldName');

    Notification::assertSentTo(
        new AnonymousNotifiable,
        SenderIdReviewed::class,
        fn (SenderIdReviewed $notification, array $channels, AnonymousNotifiable $notifiable): bool => str_contains($notification->toSms($notifiable)->content, 'Looks like a bank name'),
    );
});

test('a rejection needs a note', function (): void {
    $application = senderIdApplication($this->business, 'NewName', SenderIdStatus::Pending);

    $this->actingAs($this->admin)
        ->patch(route('admin.sender-ids.update', $application), ['decision' => 'reject'])
        ->assertSessionHasErrors(['note' => 'Tell the business why.']);
});

test('a business owner cannot review sender ids', function (): void {
    $application = senderIdApplication($this->business, 'NewName', SenderIdStatus::Pending);

    $this->actingAs($this->owner)->get(route('admin.sender-ids.index'))->assertForbidden();
    $this->actingAs($this->owner)
        ->patch(route('admin.sender-ids.update', $application), ['decision' => 'approve'])
        ->assertForbidden();
});

test('the admin queue lists pending applications first', function (): void {
    senderIdApplication(Business::factory()->create(), 'Reviewed', SenderIdStatus::Approved);
    senderIdApplication($this->business, 'Waiting', SenderIdStatus::Pending);

    $this->actingAs($this->admin)->get(route('admin.sender-ids.index'))
        ->assertInertia(fn (Inertia\Testing\AssertableInertia $page) => $page
            ->component('admin/sender-ids/index')
            ->where('applications.data.0.sender_id', 'Waiting')
            ->where('applications.data.0.business', 'Kofi Kicks'));
});

test('the database refuses a second approved sender id with the same name, ignoring case', function (): void {
    senderIdApplication(Business::factory()->create(), 'KofiKicks', SenderIdStatus::Approved);

    expect(fn () => senderIdApplication($this->business, 'kofikicks', SenderIdStatus::Approved))
        ->toThrow(Illuminate\Database\UniqueConstraintViolationException::class);
});
