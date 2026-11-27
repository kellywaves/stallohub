<?php

declare(strict_types=1);

use App\Enums\MobileMoneyNetwork;
use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;
use App\Enums\PayoutMethod;
use App\Enums\RefundStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\OrderPayout;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Notifications\OrderPayoutPaid;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    configureMoolre(['private_key' => 'moolre-private']);
    config(['services.paystack.secret_key' => 'sk_live_secret', 'services.paystack.base_url' => 'https://api.paystack.co']);

    $this->admin = User::factory()->create();
    setPermissionsTeamId(null);
    $this->admin->assignRole(Role::SUPER_ADMIN);

    $this->business = Business::factory()->create(['name' => 'Kofi Threads']);
    $this->business->forceFill([
        'payout_method' => PayoutMethod::MobileMoney,
        'payout_bank_name' => MobileMoneyNetwork::Mtn->label(),
        'payout_account_number' => '0241234567',
        'payout_account_name' => 'Kofi Mensah',
    ])->save();
    $this->owner = User::factory()->create();
    $this->business->members()->attach($this->owner);
    setPermissionsTeamId($this->business->id);
    $this->owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);
});

function adminPayout(Business $business, OrderPayoutStatus $status, PaymentProvider $provider = PaymentProvider::Moolre, array $attributes = []): OrderPayout
{
    $payment = Payment::factory()->for(Order::factory()->for($business))->create(['provider' => $provider, 'status' => PaymentAttemptStatus::Success, 'amount' => '100.00']);

    return OrderPayout::factory()->for($payment)->create(['provider' => $provider, 'status' => $status, 'net' => '90.00', ...$attributes]);
}

function fakeMoolrePayoutSuccess(): void
{
    Http::fake(['api.moolre.com/open/transact/transfer' => Http::response(['status' => '1', 'code' => 'OBGH01', 'message' => ['Pay out Successful'], 'data' => ['txstatus' => 1, 'transactionid' => '777']])]);
}

test('super-admins see disputed, failed and stuck payouts', function (): void {
    adminPayout($this->business, OrderPayoutStatus::Disputed, attributes: ['dispute_note' => 'Never came', 'disputed_at' => now()]);
    adminPayout($this->business, OrderPayoutStatus::Failed, attributes: ['failure_reason' => 'bank_manual']);
    adminPayout($this->business, OrderPayoutStatus::Releasing, attributes: ['released_at' => now()->subHours(2)]);
    adminPayout($this->business, OrderPayoutStatus::Releasing, attributes: ['released_at' => now()->subMinutes(5)]);
    adminPayout($this->business, OrderPayoutStatus::Paid);

    $this->actingAs($this->admin)->get(route('admin.order-payouts.index'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('admin/order-payouts/index')
            ->has('disputed', 1)
            ->where('disputed.0.dispute_note', 'Never came')
            ->where('disputed.0.business.name', 'Kofi Threads')
            ->has('failed', 1)
            ->where('failed.0.failure_reason', 'bank_manual')
            ->has('stuck', 1));
});

test('only super-admins can see or act on payouts', function (): void {
    $payout = adminPayout($this->business, OrderPayoutStatus::Disputed);

    $this->actingAs($this->owner)->get(route('admin.order-payouts.index'))->assertForbidden();
    $this->actingAs($this->owner)->post(route('admin.order-payouts.release', $payout))->assertForbidden();
    $this->actingAs($this->owner)->post(route('admin.order-payouts.refund', $payout))->assertForbidden();
    $this->actingAs($this->owner)->post(route('admin.order-payouts.paid', $payout), ['reference' => 'X'])->assertForbidden();
});

test('pay vendor on a disputed payout sends it and records who decided', function (): void {
    fakeMoolrePayoutSuccess();
    $payout = adminPayout($this->business, OrderPayoutStatus::Disputed);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.release', $payout))->assertRedirect();

    expect($payout->refresh())
        ->status->toBe(OrderPayoutStatus::Paid)
        ->resolved_by->toBe($this->admin->id)
        ->resolution->toBe('released');
});

test('retry on a failed payout sends a new attempt with a new reference', function (): void {
    fakeMoolrePayoutSuccess();
    $payout = adminPayout($this->business, OrderPayoutStatus::Failed, attributes: ['attempts' => 1, 'transfer_reference' => 'po_old_1']);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.release', $payout))->assertRedirect();

    expect($payout->refresh())
        ->status->toBe(OrderPayoutStatus::Paid)
        ->attempts->toBe(2)
        ->transfer_reference->not->toBe('po_old_1');
});

test('refunding a paystack dispute refunds through paystack', function (): void {
    Http::fake(['api.paystack.co/refund' => Http::response(['status' => true, 'message' => 'Queued', 'data' => ['id' => 4242]])]);
    $payout = adminPayout($this->business, OrderPayoutStatus::Disputed, PaymentProvider::Paystack);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.refund', $payout))->assertRedirect();

    expect($payout->refresh())
        ->status->toBe(OrderPayoutStatus::Refunded)
        ->resolution->toBe('refunded')
        ->resolved_by->toBe($this->admin->id)
        ->and($payout->payment->refresh())
        ->refund_status->toBe(RefundStatus::Processed)
        ->provider_refund_id->toBe('4242');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/refund');
});

test('refunding a moolre dispute needs the reference of the refund sent by hand', function (): void {
    Http::fake();
    $payout = adminPayout($this->business, OrderPayoutStatus::Disputed);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.refund', $payout))->assertSessionHasErrors('reference');
    expect($payout->refresh()->status)->toBe(OrderPayoutStatus::Disputed);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.refund', $payout), ['reference' => 'MOMO-123'])->assertRedirect();

    expect($payout->refresh()->status)->toBe(OrderPayoutStatus::Refunded)
        ->and($payout->payment->refresh()->provider_refund_id)->toBe('MOMO-123');
    Http::assertNothingSent();
});

test('a bank payout paid by hand is recorded with its reference and the owners are told', function (): void {
    Notification::fake();
    $payout = adminPayout($this->business, OrderPayoutStatus::Failed, attributes: ['failure_reason' => 'bank_manual']);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.paid', $payout), ['reference' => 'GCB-998'])->assertRedirect();

    expect($payout->refresh())
        ->status->toBe(OrderPayoutStatus::Paid)
        ->provider_transfer_id->toBe('GCB-998')
        ->paid_at->not->toBeNull();
    Notification::assertSentTo($this->owner, OrderPayoutPaid::class);
});

test('actions on payouts in the wrong state are refused', function (): void {
    Http::fake();
    $paid = adminPayout($this->business, OrderPayoutStatus::Paid);
    $held = adminPayout($this->business, OrderPayoutStatus::Held);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.refund', $held), ['reference' => 'X']);
    $this->actingAs($this->admin)->post(route('admin.order-payouts.paid', $held), ['reference' => 'X']);
    $this->actingAs($this->admin)->post(route('admin.order-payouts.release', $paid));

    expect($held->refresh()->status)->toBe(OrderPayoutStatus::Held)
        ->and($paid->refresh()->status)->toBe(OrderPayoutStatus::Paid);
    Http::assertNothingSent();
});

test('a refund that cannot be recorded is refused before paystack sends any money', function (): void {
    Http::fake();
    $payout = adminPayout($this->business, OrderPayoutStatus::Disputed, PaymentProvider::Paystack);
    $payout->payment->update(['refund_status' => RefundStatus::Processed]);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.refund', $payout));

    expect($payout->refresh()->status)->toBe(OrderPayoutStatus::Disputed);
    Http::assertNothingSent();
});

test('a refund paystack refuses leaves the dispute open', function (): void {
    Http::fake(['api.paystack.co/refund' => Http::response(['status' => false, 'message' => 'Transaction has been fully reversed'], 400)]);
    $payout = adminPayout($this->business, OrderPayoutStatus::Disputed, PaymentProvider::Paystack);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.refund', $payout))->assertSessionHasErrors('reference');

    expect($payout->refresh()->status)->toBe(OrderPayoutStatus::Disputed)
        ->and($payout->payment->refresh()->refund_status)->not->toBe(RefundStatus::Processed);
});

test('while a paystack refund is in flight the payout cannot be released', function (): void {
    $payout = adminPayout($this->business, OrderPayoutStatus::Disputed, PaymentProvider::Paystack);
    $statusDuringRefund = null;
    Http::fake(['api.paystack.co/refund' => function () use ($payout, &$statusDuringRefund) {
        $statusDuringRefund = OrderPayout::query()->findOrFail($payout->id)->status;

        return Http::response(['status' => true, 'message' => 'Queued', 'data' => ['id' => 1]]);
    }]);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.refund', $payout));

    expect($statusDuringRefund->canBeReleased())->toBeFalse()
        ->and($payout->refresh()->status)->toBe(OrderPayoutStatus::Refunded);
});

test('marking a payout paid by hand never leaves it releasable on the way', function (): void {
    Notification::fake();
    $payout = adminPayout($this->business, OrderPayoutStatus::Failed, attributes: ['failure_reason' => 'bank_manual']);
    $seen = [];
    OrderPayout::updated(function (OrderPayout $updated) use (&$seen): void {
        $seen[] = $updated->status;
    });

    $this->actingAs($this->admin)->post(route('admin.order-payouts.paid', $payout), ['reference' => 'GCB-1']);

    expect($seen)->toBe([OrderPayoutStatus::Releasing, OrderPayoutStatus::Paid]);
});

test('a paystack refund that times out stays claimed so the vendor cannot also be paid', function (): void {
    Http::fake(['api.paystack.co/refund' => fn () => throw new Illuminate\Http\Client\ConnectionException('timed out')]);
    $payout = adminPayout($this->business, OrderPayoutStatus::Disputed, PaymentProvider::Paystack);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.refund', $payout))->assertSessionHasErrors('reference');

    expect($payout->refresh()->status->canBeReleased())->toBeFalse();
    $this->actingAs($this->admin)->post(route('admin.order-payouts.release', $payout));
    expect($payout->refresh()->status)->toBe(OrderPayoutStatus::Refunded);
});

test('refunds whose outcome is unknown are listed for checking', function (): void {
    adminPayout($this->business, OrderPayoutStatus::Refunded, attributes: ['resolution' => 'refunding']);

    $this->actingAs($this->admin)->get(route('admin.order-payouts.index'))
        ->assertInertia(fn (Assert $page): Assert => $page->has('stuck', 1));
});

test('payouts flagged as paid twice or paid after a refund are listed', function (): void {
    adminPayout($this->business, OrderPayoutStatus::Paid, attributes: ['failure_reason' => 'paid_twice']);
    adminPayout($this->business, OrderPayoutStatus::Refunded, attributes: ['failure_reason' => 'paid_after_refund']);
    adminPayout($this->business, OrderPayoutStatus::Paid);

    $this->actingAs($this->admin)->get(route('admin.order-payouts.index'))
        ->assertInertia(fn (Assert $page): Assert => $page->has('flagged', 2));
});

test('checking a stuck paystack transfer applies what paystack says', function (): void {
    $payout = adminPayout($this->business, OrderPayoutStatus::Releasing, PaymentProvider::Paystack, ['transfer_reference' => 'po_stuck_1', 'released_at' => now()->subHours(2)]);
    Http::fake(['api.paystack.co/transfer/verify/po_stuck_1' => Http::response(['status' => true, 'data' => ['status' => 'success', 'transfer_code' => 'TRF_s', 'reference' => 'po_stuck_1']])]);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.check', $payout))->assertRedirect();

    expect($payout->refresh()->status)->toBe(OrderPayoutStatus::Paid);
});

test('a stuck moolre transfer is left as it is with a pointer to the moolre dashboard', function (): void {
    Http::fake();
    $payout = adminPayout($this->business, OrderPayoutStatus::Releasing, attributes: ['transfer_reference' => 'po_stuck_2']);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.check', $payout))->assertRedirect();

    expect($payout->refresh()->status)->toBe(OrderPayoutStatus::Releasing)
        ->and(session('inertia.flash_data.toast.type'))->toBe('info');
    Http::assertNothingSent();
});

test('a stuck transfer the admin found did not go through can be marked failed to retry', function (): void {
    $payout = adminPayout($this->business, OrderPayoutStatus::Releasing, attributes: ['transfer_reference' => 'po_stuck_3']);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.failed', $payout))->assertRedirect();

    expect($payout->refresh())
        ->status->toBe(OrderPayoutStatus::Failed)
        ->failure_reason->toBe('not_sent');
});

test('a stuck transfer the admin confirmed went through can be marked paid', function (): void {
    Notification::fake();
    $payout = adminPayout($this->business, OrderPayoutStatus::Releasing, attributes: ['transfer_reference' => 'po_stuck_4']);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.paid', $payout), ['reference' => 'MOOLRE-55'])->assertRedirect();

    expect($payout->refresh()->status)->toBe(OrderPayoutStatus::Paid);
});

test('an unconfirmed refund is finished or reopened by the admin', function (string $outcome, OrderPayoutStatus $status, ?string $resolution): void {
    $payout = adminPayout($this->business, OrderPayoutStatus::Refunded, PaymentProvider::Paystack, ['resolution' => 'refunding']);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.refund-outcome', $payout), ['outcome' => $outcome, 'reference' => 'RF-1'])->assertRedirect();

    expect($payout->refresh())
        ->status->toBe($status)
        ->resolution->toBe($resolution);
})->with([
    'went through' => ['refunded', OrderPayoutStatus::Refunded, 'refunded'],
    'did not happen' => ['not_refunded', OrderPayoutStatus::Disputed, null],
]);

test('stuck actions are refused on payouts that are not stuck', function (): void {
    Http::fake();
    $held = adminPayout($this->business, OrderPayoutStatus::Held);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.failed', $held));
    $this->actingAs($this->admin)->post(route('admin.order-payouts.refund-outcome', $held), ['outcome' => 'not_refunded']);

    expect($held->refresh()->status)->toBe(OrderPayoutStatus::Held);
});

test('confirming a stuck transfer as paid is not later mistaken for a double payout', function (): void {
    Notification::fake();
    $payout = adminPayout($this->business, OrderPayoutStatus::Releasing, PaymentProvider::Paystack, ['transfer_reference' => 'po_stuck_9']);

    $this->actingAs($this->admin)->post(route('admin.order-payouts.paid', $payout), ['reference' => 'TRF_seen_on_dashboard']);
    sendPaystackWebhook(['event' => 'transfer.success', 'data' => ['id' => 300, 'reference' => 'po_stuck_9', 'transfer_code' => 'TRF_seen_on_dashboard']])->assertOk();

    expect($payout->refresh())
        ->status->toBe(OrderPayoutStatus::Paid)
        ->failure_reason->toBeNull();
});
