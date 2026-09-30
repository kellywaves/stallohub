<?php

declare(strict_types=1);

use App\Enums\RefundStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);

    config([
        'services.paystack.secret_key' => 'sk_test_secret',
        'services.paystack.base_url' => 'https://api.paystack.co',
    ]);

    $this->business = Business::factory()->create(['currency' => 'GHS']);
    $this->owner = paymentMember($this->business, Role::BUSINESS_OWNER);
    $this->order = Order::factory()->for($this->business)->create(['total' => '300.00']);
});

function paymentMember(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

function paymentsSuperAdmin(): User
{
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    return $admin;
}

function signedRefundWebhook(string $event, array $data): TestResponse
{
    $raw = json_encode(['event' => $event, 'data' => $data], JSON_THROW_ON_ERROR);

    return test()->call('POST', route('webhooks.paystack'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $raw, 'sk_test_secret'),
    ], $raw);
}

test('owners and admins see their business payments, staff do not', function (string $role, bool $allowed): void {
    Payment::factory()->for($this->order)->successful()->create();
    Payment::factory()->successful()->create();

    $member = $role === Role::BUSINESS_OWNER ? $this->owner : paymentMember($this->business, $role);
    $response = $this->actingAs($member)->get(route('payments.index'));

    $allowed
        ? $response->assertInertia(fn (Assert $page): Assert => $page->component('payments/index')->has('payments.data', 1))
        : $response->assertForbidden();
})->with([
    'owner' => [Role::BUSINESS_OWNER, true],
    'business admin' => [Role::BUSINESS_ADMIN, true],
    'staff' => [Role::STAFF, false],
]);

test('payments can be filtered to outstanding refunds and found by order number', function (): void {
    $flagged = Payment::factory()->for($this->order)->needsRefund()->create();
    Payment::factory()->for($this->order)->successful()->create();
    Payment::factory()->for($this->order)->needsRefund()->create(['refund_status' => RefundStatus::Processed]);

    $this->actingAs($this->owner)->get(route('payments.index', ['refund' => 'outstanding']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('payments.data', 1)
            ->where('payments.data.0.id', $flagged->id)
            ->where('refundsOutstanding', 1));

    $this->actingAs($this->owner)->get(route('payments.index', ['search' => '#'.$this->order->order_number]))
        ->assertInertia(fn (Assert $page): Assert => $page->has('payments.data', 3));
});

test('the payment page shows curated charge details but never the raw payload', function (): void {
    $payment = Payment::factory()->for($this->order)->successful()->create();
    PaymentTransaction::query()->create([
        'payment_id' => $payment->id,
        'event' => 'charge.success',
        'reference' => $payment->reference,
        'payload' => [
            'status' => 'success',
            'channel' => 'card',
            'fees' => 450,
            'gateway_response' => 'Approved',
            'authorization' => ['last4' => '4081', 'card_type' => 'visa', 'bank' => 'TEST BANK'],
            'customer' => ['email' => 'secret@example.com'],
        ],
    ]);

    $this->actingAs($this->owner)->get(route('payments.show', $payment))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('payments/show')
            ->where('payment.charge.card', 'visa •••• 4081')
            ->where('payment.charge.fees', '4.50')
            ->where('payment.timeline.0.label', 'Paystack confirmed the charge')
            ->where('payment.timeline.0.payload', null)
            ->where('payment.metadata', null));
});

test("another business's payment answers 404", function (): void {
    $this->actingAs($this->owner)->get(route('payments.show', Payment::factory()->successful()->create()))->assertNotFound();
});

test('an owner refunds money that could not be applied to its order', function (): void {
    Http::fake(['api.paystack.co/refund' => Http::response(['status' => true, 'data' => ['id' => 3018284, 'status' => 'pending']])]);
    $payment = Payment::factory()->for($this->order)->needsRefund()->create(['metadata' => ['paid_amount_minor' => 29000, 'paid_currency' => 'GHS']]);

    $this->actingAs($this->owner)->post(route('payments.refund.store', $payment))->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/refund'
        && $request['transaction'] === $payment->provider_transaction_id
        && $request['amount'] === 29000);

    $payment->refresh();

    expect($payment->refund_status)->toBe(RefundStatus::Pending)
        ->and($payment->provider_refund_id)->toBe('3018284')
        ->and($payment->refund_requested_by)->toBe($this->owner->id)
        ->and($payment->transactions()->where('event', 'refund.requested')->exists())->toBeTrue();
});

test('a payment that was applied to its order, or is already being refunded, cannot be refunded', function (array $state): void {
    Http::fake();
    $payment = Payment::factory()->for($this->order)->create($state);

    $this->actingAs($this->owner)->post(route('payments.refund.store', $payment))->assertSessionHasErrors('refund');

    Http::assertNothingSent();
})->with([
    'applied to the order' => [['status' => 'success', 'provider_transaction_id' => '123', 'requires_refund' => false]],
    'refund already pending' => [['status' => 'success', 'provider_transaction_id' => '123', 'requires_refund' => true, 'refund_status' => 'pending']],
]);

test("paystack's refusal is shown and nothing changes", function (): void {
    Http::fake(['api.paystack.co/refund' => Http::response(['status' => false, 'message' => 'Transaction has been fully reversed'], 400)]);
    $payment = Payment::factory()->for($this->order)->needsRefund()->create();

    $this->actingAs($this->owner)->post(route('payments.refund.store', $payment))
        ->assertSessionHasErrors(['refund' => 'Transaction has been fully reversed']);

    expect($payment->refresh()->refund_status)->toBeNull();
});

test('staff cannot refund', function (): void {
    Http::fake();
    $payment = Payment::factory()->for($this->order)->needsRefund()->create();

    $this->actingAs(paymentMember($this->business, Role::STAFF))->post(route('payments.refund.store', $payment))->assertForbidden();

    Http::assertNothingSent();
});

test('refund webhooks move the refund forward and never back', function (): void {
    $payment = Payment::factory()->for($this->order)->needsRefund()->create(['refund_status' => RefundStatus::Pending]);
    $data = ['transaction_reference' => $payment->reference, 'amount' => '30000', 'currency' => 'GHS'];

    signedRefundWebhook('refund.processed', [...$data, 'status' => 'processed'])->assertOk();
    signedRefundWebhook('refund.pending', [...$data, 'status' => 'pending'])->assertOk();

    $payment->refresh();

    expect($payment->refund_status)->toBe(RefundStatus::Processed)
        ->and($payment->refunded_at)->not->toBeNull()
        ->and($payment->isRefundOutstanding())->toBeFalse()
        ->and($payment->transactions()->where('event', 'like', 'refund.%')->count())->toBe(2);
});

test('super-admins see every business and the raw data; members cannot open the admin pages', function (): void {
    $payment = Payment::factory()->for($this->order)->successful()->create(['metadata' => ['channel' => 'card']]);
    Payment::factory()->successful()->create();
    PaymentTransaction::query()->create(['event' => 'charge.success', 'reference' => 'UNKNOWN-REF', 'payload' => ['status' => 'success']]);
    $admin = paymentsSuperAdmin();

    $this->actingAs($admin)->get(route('admin.payments.index'))
        ->assertInertia(fn (Assert $page): Assert => $page->component('admin/payments/index')->has('payments.data', 2));

    $this->actingAs($admin)->get(route('admin.payments.show', $payment))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('admin/payments/show')
            ->where('payment.metadata.channel', 'card')
            ->where('payment.business.id', $this->business->id));

    $this->actingAs($admin)->get(route('admin.payment-events.index', ['matched' => 'no']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('admin/payment-events/index')
            ->has('events.data', 1)
            ->where('events.data.0.reference', 'UNKNOWN-REF'));

    $this->actingAs($this->owner)->get(route('admin.payments.index'))->assertForbidden();
    $this->actingAs($this->owner)->get(route('admin.payments.show', $payment))->assertForbidden();
    $this->actingAs($this->owner)->get(route('admin.payment-events.index'))->assertForbidden();
});
