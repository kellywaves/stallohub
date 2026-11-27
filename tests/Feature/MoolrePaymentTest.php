<?php

declare(strict_types=1);

use App\Actions\CreateOrder;
use App\Actions\ExpireOrder;
use App\Actions\MarkOrderPaid;
use App\Enums\OrderStatus;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Notifications\OrderPaymentReceived;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    configureMoolre();

    $this->business = Business::factory()->create(['currency' => 'GHS']);

    $variation = Product::factory()->for($this->business)->create(['price' => '150.00'])->variations()->sole();

    $this->order = app(CreateOrder::class)->handle(
        $this->business,
        ['name' => 'Ama', 'phone' => '024 123 4567'],
        [['product_variation_id' => $variation->id, 'quantity' => 2]],
        [],
        PaymentMethod::Cash,
    );
});

function fakeMoolreLink(): void
{
    Http::fake([
        'api.moolre.com/embed/link' => Http::response([
            'status' => 1, 'code' => 'POS09', 'message' => 'Created',
            'data' => ['reference' => 'ML-1', 'authorization_url' => 'https://pos.moolre.com/pay/abc123'],
        ]),
    ]);
}

function startMoolreCheckout(Order $order): Payment
{
    fakeMoolreLink();

    test()->post(route('public-orders.payments.store', $order->public_token))
        ->assertRedirect('https://pos.moolre.com/pay/abc123');

    return $order->payments()->where('status', PaymentAttemptStatus::Pending)->sole();
}

/**
 * @return array<string, mixed>
 */
function moolreCallback(Payment $payment, array $data = [], string $event = 'payment.succeeded', string $eventId = 'evt_1'): array
{
    return [
        'status' => 1,
        'code' => $event === 'payment.succeeded' ? 'P01' : 'P02',
        'message' => 'Payment',
        'data' => [
            'txstatus' => $event === 'payment.succeeded' ? 1 : 2,
            'payer' => '233241234567',
            'accountnumber' => '1000000000001',
            'amount' => '300.00',
            'value' => '297.00',
            'transactionid' => '31772290',
            'externalref' => $payment->reference,
            'ts' => '2026-11-25 10:00:00',
            ...$data,
        ],
        'event_id' => $eventId,
        'event' => $event,
        'created' => '2026-11-25T10:00:00Z',
    ];
}

function sendMoolreWebhook(array $body, ?string $secret = 'whsec', ?int $timestamp = null): Illuminate\Testing\TestResponse
{
    $raw = json_encode($body, JSON_THROW_ON_ERROR);
    $timestamp ??= now()->getTimestamp();

    $headers = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_MOOLRE_EVENT_ID' => (string) ($body['event_id'] ?? ''),
        'HTTP_X_MOOLRE_EVENT' => (string) ($body['event'] ?? ''),
    ];

    if ($secret !== null) {
        $headers['HTTP_X_MOOLRE_SIGNATURE'] = 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$raw, $secret);
    }

    return test()->call('POST', route('webhooks.moolre'), [], [], [], $headers, $raw);
}

function fakeMoolreStatus(int $txstatus, string $amount = '300.00'): void
{
    Http::fake([
        'api.moolre.com/open/transact/status' => Http::response([
            'status' => 1, 'code' => 'SS01', 'message' => 'Status',
            'data' => ['txstatus' => $txstatus, 'amount' => $amount, 'transactionid' => '31772290', 'externalref' => 'x'],
        ]),
    ]);
}

test('paying sends the customer to a moolre payment link for the order total', function (): void {
    $payment = startMoolreCheckout($this->order);

    expect($payment->amount)->toBe('300.00')
        ->and($payment->currency)->toBe('GHS')
        ->and($payment->provider)->toBe(PaymentProvider::Moolre);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.moolre.com/embed/link'
        && $request['amount'] === '300.00'
        && $request['externalref'] === $payment->reference
        && $request['email'] === '233241234567@customers.test'
        && $request['redirect'] === route('public-orders.payments.return', $this->order->public_token)
        && $request['callback'] === route('webhooks.moolre'));
});

test('starting a new checkout abandons the previous unfinished one', function (): void {
    $first = startMoolreCheckout($this->order);
    $second = startMoolreCheckout($this->order);

    expect($first->refresh()->status)->toBe(PaymentAttemptStatus::Abandoned)
        ->and($second->reference)->not->toBe($first->reference);
});

test('online payment is refused when it is switched off or the order cannot be paid', function (Closure $prepare): void {
    $prepare($this->order);
    Http::fake();

    $this->from(route('public-orders.show', $this->order->public_token))
        ->post(route('public-orders.payments.store', $this->order->public_token))
        ->assertRedirect(route('public-orders.show', $this->order->public_token));

    expect(session('inertia.flash_data.toast.type'))->toBe('error')
        ->and($this->order->payments()->exists())->toBeFalse();
    Http::assertNothingSent();
})->with([
    'switched off' => fn () => config(['services.moolre.enabled' => false]),
    'already paid' => fn (Order $order) => app(MarkOrderPaid::class)->handle($order),
]);

test('a moolre error while starting checkout shows the customer a plain message, not the provider error', function (): void {
    Http::fake(['api.moolre.com/*' => Http::response(['status' => 0, 'code' => 'INP01', 'message' => 'Invalid account'])]);

    $this->from(route('public-orders.show', $this->order->public_token))
        ->post(route('public-orders.payments.store', $this->order->public_token));

    expect(session('inertia.flash_data.toast'))->toBe(['type' => 'error', 'message' => 'We could not start the payment. Please try again in a moment.'])
        ->and($this->order->payments()->sole()->status)->toBe(PaymentAttemptStatus::Failed);
});

test('a signed payment.succeeded webhook marks the order paid', function (): void {
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment))->assertOk();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($this->order->status)->toBe(OrderStatus::Confirmed)
        ->and($payment->refresh()->status)->toBe(PaymentAttemptStatus::Success)
        ->and($payment->provider_transaction_id)->toBe('31772290')
        ->and(PaymentTransaction::query()->sole())
        ->event->toBe('payment.succeeded')
        ->provider_event_id->toBe('evt_1')
        ->processed_at->not->toBeNull();
});

test('a payment.failed webhook fails the attempt and leaves the order unpaid', function (): void {
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment, [], 'payment.failed'))->assertOk();

    expect($payment->refresh()->status)->toBe(PaymentAttemptStatus::Failed)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Pending);
});

test('a webhook with a bad, missing or stale signature is rejected and changes nothing', function (?string $secret, int $ageSeconds): void {
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment), $secret, now()->getTimestamp() - $ageSeconds)->assertUnauthorized();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Pending)
        ->and(PaymentTransaction::query()->exists())->toBeFalse();
})->with([
    'wrong secret' => ['not-the-secret', 0],
    'no signature' => [null, 0],
    'stale timestamp' => ['whsec', 301],
]);

test('the same event delivered twice is applied once', function (): void {
    Notification::fake();
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment))->assertOk();
    sendMoolreWebhook(moolreCallback($payment))->assertOk();

    expect(PaymentTransaction::query()->count())->toBe(1)
        ->and($payment->refresh()->requires_refund)->toBeFalse();
    Notification::assertSentOnDemandTimes(OrderPaymentReceived::class, 1);
});

test('the webhook and the return check together still count the payment once', function (): void {
    Notification::fake();
    $payment = startMoolreCheckout($this->order);
    fakeMoolreStatus(1);

    sendMoolreWebhook(moolreCallback($payment))->assertOk();
    $this->get(route('public-orders.payments.return', $this->order->public_token));

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($payment->refresh()->requires_refund)->toBeFalse();
    Notification::assertSentOnDemandTimes(OrderPaymentReceived::class, 1);
});

test('an amount without decimals still matches the order total', function (): void {
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment, ['amount' => '300']))->assertOk();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($payment->refresh()->requires_refund)->toBeFalse();
});

test('a short payment is flagged for refund instead of marking the order paid', function (): void {
    $payment = startMoolreCheckout($this->order);
    Notification::fake();

    sendMoolreWebhook(moolreCallback($payment, ['amount' => '100.00']))->assertOk();

    Notification::assertNothingSent();
    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Pending)
        ->and($payment->refresh()->status)->toBe(PaymentAttemptStatus::Success)
        ->and($payment->requires_refund)->toBeTrue();
});

test('a payment for an order that closed meanwhile is flagged for refund', function (): void {
    $payment = startMoolreCheckout($this->order);
    $this->order->update(['status' => OrderStatus::Expired]);

    sendMoolreWebhook(moolreCallback($payment))->assertOk();

    expect($payment->refresh()->requires_refund)->toBeTrue()
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Expired);
});

test('the webhook still confirms a pending payment after online payments are switched off', function (): void {
    $payment = startMoolreCheckout($this->order);
    config(['services.moolre.enabled' => false]);

    sendMoolreWebhook(moolreCallback($payment))->assertOk();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
});

test('webhooks for unknown references, tests or other events are recorded for later', function (): void {
    sendMoolreWebhook(['event' => 'payment.succeeded', 'event_id' => 'evt_a', 'data' => ['externalref' => 'NOT-OURS', 'txstatus' => 1]])->assertOk();
    sendMoolreWebhook(['event' => 'webhook.test', 'event_id' => 'evt_b', 'code' => 'WHT00'])->assertOk();

    expect(PaymentTransaction::query()->pluck('event')->sort()->values()->all())->toBe(['payment.succeeded', 'webhook.test'])
        ->and(PaymentTransaction::query()->whereNull('payment_id')->count())->toBe(2);
});

test('returning from checkout checks the status with moolre and marks the order paid', function (): void {
    $payment = startMoolreCheckout($this->order);
    fakeMoolreStatus(1);

    $this->get(route('public-orders.payments.return', [$this->order->public_token, 'status' => 'failed']))
        ->assertRedirect(route('public-orders.show', $this->order->public_token));

    expect($payment->refresh()->status)->toBe(PaymentAttemptStatus::Success)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and(session('inertia.flash_data.toast.type'))->toBe('success');
});

test('returning while moolre still has no answer leaves the payment pending', function (): void {
    $payment = startMoolreCheckout($this->order);
    fakeMoolreStatus(0);

    $this->get(route('public-orders.payments.return', $this->order->public_token));

    expect($payment->refresh()->status)->toBe(PaymentAttemptStatus::Pending)
        ->and(session('inertia.flash_data.toast.type'))->toBe('info');
});

test('an order is not expired while a checkout is in progress', function (): void {
    startMoolreCheckout($this->order);
    $this->travel(Order::UNTOUCHED_HOLD_HOURS)->hours();
    $this->order->payments()->update(['created_at' => now()->subMinutes(5)]);

    expect(app(ExpireOrder::class)->handle($this->order))->toBeFalse();
});

test('the order page offers online payment only when it is switched on', function (): void {
    $this->get(route('public-orders.show', $this->order->public_token))
        ->assertInertia(fn (Assert $page): Assert => $page->where('order.can_pay_online', true));

    config(['services.moolre.enabled' => false]);

    $this->get(route('public-orders.show', $this->order->public_token))
        ->assertInertia(fn (Assert $page): Assert => $page->where('order.can_pay_online', false));
});

test('a confirmed online payment texts the customer a receipt with their order link', function (): void {
    Notification::fake();
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment))->assertOk();

    Notification::assertSentOnDemand(
        OrderPaymentReceived::class,
        fn (OrderPaymentReceived $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes === ['sms' => $this->order->customer->phone],
    );
});

test('the migration deletes paystack payments and keeps moolre ones', function (): void {
    $paystack = Payment::factory()->create(['provider' => 'paystack']);
    PaymentTransaction::query()->create(['payment_id' => $paystack->id, 'event' => 'charge.success', 'reference' => $paystack->reference, 'payload' => []]);
    PaymentTransaction::query()->create(['event' => 'transfer.success', 'payload' => []]);
    $moolre = Payment::factory()->create(['provider' => 'moolre']);
    PaymentTransaction::query()->create(['payment_id' => $moolre->id, 'event' => 'payment.succeeded', 'reference' => $moolre->reference, 'payload' => []]);

    $migration = require database_path('migrations/2026_11_25_000000_replace_paystack_with_moolre.php');
    $migration->deletePaystackData();

    expect(Payment::query()->pluck('id')->all())->toBe([$moolre->id])
        ->and(PaymentTransaction::query()->sole()->payment_id)->toBe($moolre->id);
});

test('a wallet webhook carrying several hooks confirms each payment', function (): void {
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook([
        'status' => 1,
        'data' => [
            'event' => 'payment.succeeded',
            'event_id' => 'evt_wallet_1',
            'hooks' => [moolreCallback($payment)],
        ],
    ])->assertOk();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
});

test('the deprecated callback secret is never stored', function (): void {
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment, ['secret' => 'wallet-secret-value']))->assertOk();
    sendMoolreWebhook(['event' => 'webhook.test', 'event_id' => 'evt_t', 'data' => ['secret' => 'wallet-secret-value']])->assertOk();

    expect(PaymentTransaction::query()->get()->map(fn (PaymentTransaction $transaction): string => json_encode($transaction->payload))->implode(''))
        ->not->toContain('wallet-secret-value');
});

test('online payments stay off without a webhook secret, so nothing goes unconfirmed', function (): void {
    configureMoolre(['webhook_secret' => null]);

    expect($this->business->acceptsOnlinePayments())->toBeFalse();
});

test('a link payment with no webhook is settled from its status on a schedule', function (int $txstatus, PaymentAttemptStatus $expected): void {
    $payment = startMoolreCheckout($this->order);
    fakeMoolreStatus($txstatus);

    $this->travel(11)->minutes();
    $this->artisan('payments:settle-requests')->assertSuccessful();

    expect($payment->refresh()->status)->toBe($expected);
})->with([
    'paid' => [1, PaymentAttemptStatus::Success],
    'failed' => [2, PaymentAttemptStatus::Failed],
    'still pending' => [0, PaymentAttemptStatus::Pending],
]);

test('a link payment still unanswered after its link expired is left behind', function (): void {
    $payment = startMoolreCheckout($this->order);
    fakeMoolreStatus(0);

    $this->travel(75)->minutes();
    $this->artisan('payments:settle-requests')->assertSuccessful();

    expect($payment->refresh()->status)->toBe(PaymentAttemptStatus::Abandoned);
});

test('a short payment shows the amount actually received as the refund owed', function (): void {
    $payment = startMoolreCheckout($this->order);
    sendMoolreWebhook(moolreCallback($payment, ['amount' => '100.00']))->assertOk();

    expect($payment->refresh()->refundAmount())->toBe('100.00')
        ->and($payment->toListItem()['refund_amount'])->toBe('100.00');
});

test('the return page asks moolre at most once every few seconds per payment', function (): void {
    startMoolreCheckout($this->order);
    fakeMoolreStatus(0);

    $this->get(route('public-orders.payments.return', $this->order->public_token));
    $this->get(route('public-orders.payments.return', $this->order->public_token));

    $statusChecks = fn (): int => Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/open/transact/status'))->count();

    expect($statusChecks())->toBe(1);

    $this->travel(16)->seconds();
    $this->get(route('public-orders.payments.return', $this->order->public_token));

    expect($statusChecks())->toBe(2);
});

test('a status check that changes nothing is not written to the payment log', function (): void {
    $payment = startMoolreCheckout($this->order);
    fakeMoolreStatus(0);

    $this->get(route('public-orders.payments.return', $this->order->public_token));

    expect($payment->refresh()->status)->toBe(PaymentAttemptStatus::Pending)
        ->and(PaymentTransaction::query()->where('event', 'return.check')->exists())->toBeFalse();
});

test('a failed payment shows the reason moolre gave in the timeline', function (): void {
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment, ['reason' => 'Insufficient funds'], 'payment.failed'))->assertOk();

    expect(PaymentTransaction::query()->sole()->toTimelineItem()['gateway_response'])->toBe('Insufficient funds');
});
