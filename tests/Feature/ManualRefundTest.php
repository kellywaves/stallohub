<?php

declare(strict_types=1);

use App\Enums\RefundStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);

    $this->admin = User::factory()->create();
    setPermissionsTeamId(null);
    $this->admin->assignRole(Role::SUPER_ADMIN);

    $this->business = Business::factory()->create();
    $this->owner = User::factory()->create();
    $this->business->members()->attach($this->owner);
    setPermissionsTeamId($this->business->id);
    $this->owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);

    $this->payment = Payment::factory()->for(Order::factory()->for($this->business))->needsRefund()->create();
});

test('an admin records a refund sent outside the app', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.payments.refund.store', $this->payment), ['reference' => 'MOMO-REV-1'])
        ->assertSessionHasNoErrors();

    $payment = $this->payment->refresh();

    expect($payment->refund_status)->toBe(RefundStatus::Processed)
        ->and($payment->refunded_at)->not->toBeNull()
        ->and($payment->provider_refund_id)->toBe('MOMO-REV-1')
        ->and($payment->refund_requested_by)->toBe($this->admin->id)
        ->and($payment->isRefundOutstanding())->toBeFalse()
        ->and($payment->transactions()->where('event', 'refund.manual')->exists())->toBeTrue()
        ->and(Payment::query()->refundOutstanding()->count())->toBe(0);
});

test('a reference is needed to record a refund', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.payments.refund.store', $this->payment), ['reference' => ''])
        ->assertSessionHasErrors('reference');

    expect($this->payment->refresh()->refund_status)->toBeNull();
});

test('a payment that is not owed back cannot be marked refunded', function (array $state): void {
    $payment = Payment::factory()->for(Order::factory()->for($this->business))->successful()->create($state);

    $this->actingAs($this->admin)
        ->post(route('admin.payments.refund.store', $payment), ['reference' => 'X'])
        ->assertSessionHasErrors('refund');
})->with([
    'applied to its order' => [['requires_refund' => false]],
    'already refunded' => [['requires_refund' => true, 'refund_status' => RefundStatus::Processed]],
]);

test('business members cannot record refunds and no longer have a refund permission', function (): void {
    $this->actingAs($this->owner)
        ->post(route('admin.payments.refund.store', $this->payment), ['reference' => 'X'])
        ->assertForbidden();

    expect(collect(Permission::businessPermissions())->flatten())->not->toContain('payments:refund')
        ->and(Route::has('payments.refund.store'))->toBeFalse();
});

test('the business sees the refund is handled by StalloHub, without a refund button', function (): void {
    setPermissionsTeamId($this->business->id);

    $this->actingAs($this->owner)->get(route('payments.show', $this->payment))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('payment.refund.can_refund', false)
            ->where('payment.refund_outstanding', true));
});
