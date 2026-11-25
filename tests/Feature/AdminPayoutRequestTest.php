<?php

declare(strict_types=1);

use App\Enums\PayoutRequestStatus;
use App\Models\Business;
use App\Models\PayoutRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PayoutRequestProcessed;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);

    $this->admin = User::factory()->create();
    setPermissionsTeamId(null);
    $this->admin->assignRole(Role::SUPER_ADMIN);

    $this->business = Business::factory()->create(['name' => 'Kofi Threads']);
    $this->owner = User::factory()->create();
    $this->business->members()->attach($this->owner);
    setPermissionsTeamId($this->business->id);
    $this->owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);

    $this->request = PayoutRequest::factory()->for($this->business)->pending()->create([
        'amount' => '120.00',
        'account_number' => '0241234567',
        'requested_by' => $this->owner->id,
    ]);
});

test('admins see pending requests with the full account to pay into', function (): void {
    PayoutRequest::factory()->paid()->create();

    $this->actingAs($this->admin)->get(route('admin.payout-requests.index'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('admin/payout-requests/index')
            ->has('payoutRequests.data', 1)
            ->where('payoutRequests.data.0.account_number', '0241234567')
            ->where('payoutRequests.data.0.business.name', 'Kofi Threads')
            ->where('pendingCount', 1));

    $this->actingAs($this->admin)->get(route('admin.payout-requests.index', ['status' => 'paid']))
        ->assertInertia(fn (Assert $page): Assert => $page->has('payoutRequests.data', 1));
});

test('marking a request paid stores the reference and tells the owner', function (): void {
    Notification::fake();

    $this->actingAs($this->admin)
        ->put(route('admin.payout-requests.update', $this->request), ['status' => 'paid', 'reference' => 'MOMO-778899'])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($this->request->refresh())
        ->status->toBe(PayoutRequestStatus::Paid)
        ->reference->toBe('MOMO-778899')
        ->processed_by->toBe($this->admin->id)
        ->processed_at->not->toBeNull();

    Notification::assertSentTo($this->owner, PayoutRequestProcessed::class,
        fn (PayoutRequestProcessed $notification): bool => str_contains($notification->toSms($this->owner)->content, 'MOMO-778899'));
});

test('rejecting a request needs a reason, which the owner is told', function (): void {
    Notification::fake();

    $this->actingAs($this->admin)
        ->put(route('admin.payout-requests.update', $this->request), ['status' => 'rejected'])
        ->assertSessionHasErrors('note');

    $this->actingAs($this->admin)
        ->put(route('admin.payout-requests.update', $this->request), ['status' => 'rejected', 'note' => 'Account name does not match.'])
        ->assertSessionHasNoErrors();

    expect($this->request->refresh()->status)->toBe(PayoutRequestStatus::Rejected);
    Notification::assertSentTo($this->owner, PayoutRequestProcessed::class,
        fn (PayoutRequestProcessed $notification): bool => str_contains($notification->toSms($this->owner)->content, 'Account name does not match.'));
});

test('marking paid needs a reference', function (): void {
    $this->actingAs($this->admin)
        ->put(route('admin.payout-requests.update', $this->request), ['status' => 'paid'])
        ->assertSessionHasErrors('reference');

    expect($this->request->refresh()->status)->toBe(PayoutRequestStatus::Pending);
});

test('a request that was already processed cannot be changed', function (): void {
    $this->request->update(['status' => PayoutRequestStatus::Paid, 'reference' => 'FIRST']);

    $this->actingAs($this->admin)
        ->put(route('admin.payout-requests.update', $this->request), ['status' => 'rejected', 'note' => 'Oops'])
        ->assertSessionHasErrors('status');

    expect($this->request->refresh())
        ->status->toBe(PayoutRequestStatus::Paid)
        ->reference->toBe('FIRST');
});

test('business owners cannot see or process payout requests', function (): void {
    $this->actingAs($this->owner)->get(route('admin.payout-requests.index'))->assertForbidden();
    $this->actingAs($this->owner)
        ->put(route('admin.payout-requests.update', $this->request), ['status' => 'paid', 'reference' => 'X'])
        ->assertForbidden();

    expect($this->request->refresh()->status)->toBe(PayoutRequestStatus::Pending);
});
