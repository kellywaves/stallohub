<?php

declare(strict_types=1);

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BusinessApplicationReviewed;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    Notification::fake();

    $this->admin = User::factory()->create();
    setPermissionsTeamId(null);
    $this->admin->assignRole(Role::SUPER_ADMIN);

    $this->applicant = User::factory()->create();
    $this->business = Business::factory()->create([
        'name' => 'Ama Styles',
        'status' => BusinessStatus::UnderReview,
        'created_by' => $this->applicant->id,
        'submitted_at' => now(),
    ]);
    $this->business->members()->attach($this->applicant);
    setPermissionsTeamId($this->business->id);
    $this->applicant->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);
});

test('the admin sees the application and can review it', function (): void {
    $this->actingAs($this->admin)->get(route('admin.businesses.show', $this->business))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('application.applicant.email', $this->applicant->email)
            ->where('application.can_review', true)
            ->has('application.checklist'));

    $this->actingAs($this->admin)->get(route('admin.businesses.index'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('awaitingReview', 1));
});

test('approving an application puts the store live and emails the owner', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.businesses.approval.store', $this->business))
        ->assertRedirect(route('admin.businesses.show', $this->business));

    $business = $this->business->refresh();

    expect($business->status)->toBe(BusinessStatus::Active)
        ->and($business->reviewed_by)->toBe($this->admin->id)
        ->and($business->reviewed_at)->not->toBeNull();

    $this->get(route('storefront.show', $business))->assertOk();

    Notification::assertSentTo($this->applicant, BusinessApplicationReviewed::class, fn ($notification): bool => $notification->business->status === BusinessStatus::Active);
});

test('requesting changes or rejecting needs a note, which the owner is emailed', function (string $route, BusinessStatus $status): void {
    $this->actingAs($this->admin)->post(route($route, $this->business), ['note' => ''])
        ->assertSessionHasErrors('note');

    expect($this->business->refresh()->status)->toBe(BusinessStatus::UnderReview);

    $this->actingAs($this->admin)->post(route($route, $this->business), ['note' => 'Please upload a real logo.'])
        ->assertRedirect(route('admin.businesses.show', $this->business));

    expect($this->business->refresh()->status)->toBe($status)
        ->and($this->business->review_note)->toBe('Please upload a real logo.');

    $this->get(route('storefront.show', $this->business))->assertNotFound();

    Notification::assertSentTo($this->applicant, BusinessApplicationReviewed::class);
})->with([
    'changes requested' => ['admin.businesses.changes-request.store', BusinessStatus::ChangesRequested],
    'rejected' => ['admin.businesses.rejection.store', BusinessStatus::Rejected],
]);

test('only super-admins can review applications', function (): void {
    $this->actingAs($this->applicant)
        ->post(route('admin.businesses.approval.store', $this->business))
        ->assertForbidden();

    $this->actingAs($this->applicant)
        ->post(route('admin.businesses.rejection.store', $this->business), ['note' => 'No'])
        ->assertForbidden();

    expect($this->business->refresh()->status)->toBe(BusinessStatus::UnderReview);
    Notification::assertNothingSent();
});

test('only applications under review can be decided', function (): void {
    $this->business->update(['status' => BusinessStatus::Draft]);

    $this->actingAs($this->admin)->post(route('admin.businesses.approval.store', $this->business));

    expect($this->business->refresh()->status)->toBe(BusinessStatus::Draft)
        ->and(session('inertia.flash_data.toast'))->toBe(['type' => 'error', 'message' => 'Only applications under review can be reviewed.']);

    Notification::assertNothingSent();
});
