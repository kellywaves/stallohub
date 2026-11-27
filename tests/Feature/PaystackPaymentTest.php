<?php

declare(strict_types=1);

use App\Actions\CreateOrder;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Product;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    configurePaystack();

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

function startPaystackCheckout(Order $order): Payment
{
    Http::fake(['api.paystack.co/transaction/initialize' => Http::response([
        'status' => true, 'message' => 'Authorization URL created',
        'data' => ['authorization_url' => 'https://checkout.paystack.com/abc123'],
    ])]);

    test()->post(route('public-orders.payments.store', $order->public_token))
        ->assertRedirect('https://checkout.paystack.com/abc123');

    return $order->payments()->where('status', PaymentAttemptStatus::Pending)->sole();
}

/**
 * @return array<string, mixed>
 */
function paystackCharge(Payment $payment, array $data = [], string $event = 'charge.success'): array
{
    return [
        'event' => $event,
        'data' => [
            'id' => 4099260516,
            'status' => $event === 'charge.success' ? 'success' : 'failed',
            'reference' => $payment->reference,
            'amount' => 30000,
            'currency' => 'GHS',
            'channel' => 'mobile_money',
            ...$data,
        ],
    ];
}

function sendPaystackWebhook(array $body, ?string $secret = 'sk_live_secret'): Illuminate\Testing\TestResponse
{
    $raw = json_encode($body, JSON_THROW_ON_ERROR);
    $headers = ['CONTENT_TYPE' => 'application/json'];

    if ($secret !== null) {
        $headers['HTTP_X_PAYSTACK_SIGNATURE'] = hash_hmac('sha512', $raw, $secret);
    }

    return test()->call('POST', route('webhooks.paystack'), [], [], [], $headers, $raw);
}

test('paying sends the customer to a paystack checkout for the order total', function (): void {
    $payment = startPaystackCheckout($this->order);

    expect($payment->provider)->toBe(PaymentProvider::Paystack)
        ->and($payment->amount)->toBe('300.00');
});

test('a signed charge.success webhook marks the order paid', function (): void {
    $payment = startPaystackCheckout($this->order);

    sendPaystackWebhook(paystackCharge($payment))->assertOk();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($payment->refresh()->status)->toBe(PaymentAttemptStatus::Success)
        ->and($payment->provider_transaction_id)->toBe('4099260516');
});

test('a charge.failed webhook fails the attempt and leaves the order unpaid', function (): void {
    $payment = startPaystackCheckout($this->order);

    sendPaystackWebhook(paystackCharge($payment, event: 'charge.failed'))->assertOk();

    expect($payment->refresh()->status)->toBe(PaymentAttemptStatus::Failed)
        ->and($this->order->refresh()->payment_status)->not->toBe(PaymentStatus::Paid);
});

test('a webhook with a bad or missing signature is rejected and changes nothing', function (?string $secret): void {
    $payment = startPaystackCheckout($this->order);

    sendPaystackWebhook(paystackCharge($payment), $secret)->assertUnauthorized();

    expect($payment->refresh()->status)->toBe(PaymentAttemptStatus::Pending);
})->with([
    'wrong secret' => ['sk_live_other'],
    'no signature' => [null],
]);

test('the same charge.success delivered twice is applied once', function (): void {
    $payment = startPaystackCheckout($this->order);

    sendPaystackWebhook(paystackCharge($payment))->assertOk();
    sendPaystackWebhook(paystackCharge($payment))->assertOk();

    expect($this->order->payments()->where('status', PaymentAttemptStatus::Success)->count())->toBe(1)
        ->and(PaymentTransaction::query()->where('event', 'charge.success')->count())->toBe(1);
});

test('a short amount is flagged for refund instead of marking the order paid', function (): void {
    $payment = startPaystackCheckout($this->order);

    sendPaystackWebhook(paystackCharge($payment, ['amount' => 14000]))->assertOk();

    expect($payment->refresh()->requires_refund)->toBeTrue()
        ->and($this->order->refresh()->payment_status)->not->toBe(PaymentStatus::Paid);
});

test('the webhook still confirms a pending paystack payment after paystack is switched off', function (): void {
    $payment = startPaystackCheckout($this->order);
    config(['services.paystack.enabled' => false]);

    sendPaystackWebhook(paystackCharge($payment))->assertOk();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
});

test('returning from paystack checkout verifies the payment and marks the order paid', function (): void {
    $payment = startPaystackCheckout($this->order);
    Http::fake(['api.paystack.co/transaction/verify/*' => Http::response([
        'status' => true, 'message' => 'Verified', 'data' => paystackCharge($payment)['data'],
    ])]);

    $this->get(route('public-orders.payments.return', [$this->order->public_token, 'reference' => $payment->reference]))
        ->assertRedirect(route('public-orders.show', $this->order->public_token));

    expect($payment->refresh()->status)->toBe(PaymentAttemptStatus::Success)
        ->and(session('inertia.flash_data.toast.type'))->toBe('success');
});

test('the webhook and the return check together still count the payment once', function (): void {
    $payment = startPaystackCheckout($this->order);
    sendPaystackWebhook(paystackCharge($payment))->assertOk();
    Http::fake(['api.paystack.co/transaction/verify/*' => Http::response([
        'status' => true, 'message' => 'Verified', 'data' => paystackCharge($payment)['data'],
    ])]);

    $this->get(route('public-orders.payments.return', $this->order->public_token));

    expect($this->order->payments()->where('status', PaymentAttemptStatus::Success)->count())->toBe(1)
        ->and($payment->refresh()->requires_refund)->toBeFalse();
});

test('a paystack charge in another currency is flagged for refund instead of marking the order paid', function (): void {
    $payment = startPaystackCheckout($this->order);

    sendPaystackWebhook(paystackCharge($payment, ['currency' => 'NGN']))->assertOk();

    expect($payment->refresh()->requires_refund)->toBeTrue()
        ->and($this->order->refresh()->payment_status)->not->toBe(PaymentStatus::Paid);
});

test('a paystack webhook naming a payment started with moolre changes nothing', function (): void {
    $payment = startPaystackCheckout($this->order);
    $payment->update(['provider' => PaymentProvider::Moolre]);

    sendPaystackWebhook(paystackCharge($payment))->assertOk();

    expect($payment->refresh()->status)->toBe(PaymentAttemptStatus::Pending)
        ->and($this->order->refresh()->payment_status)->not->toBe(PaymentStatus::Paid);
});

test('pages name the active payment provider, or none when online payments are off', function (): void {
    $this->get(route('home'))->assertInertia(fn (Inertia\Testing\AssertableInertia $page) => $page->where('paymentProvider', 'Paystack'));

    configureMoolre();
    $this->get(route('home'))->assertInertia(fn (Inertia\Testing\AssertableInertia $page) => $page->where('paymentProvider', 'Moolre'));

    config(['services.moolre.enabled' => false]);
    $this->get(route('home'))->assertInertia(fn (Inertia\Testing\AssertableInertia $page) => $page->where('paymentProvider', null));
});

test('other paystack events are logged without card tokens or customer details', function (): void {
    sendPaystackWebhook([
        'event' => 'charge.dispute.create',
        'data' => [
            'id' => 77,
            'status' => 'awaiting-merchant-feedback',
            'transaction' => ['reference' => 'SH-1', 'authorization' => ['authorization_code' => 'AUTH_reusable']],
            'authorization' => ['authorization_code' => 'AUTH_reusable', 'last4' => '4081'],
            'customer' => ['email' => 'ama@example.com'],
        ],
    ])->assertOk();

    $payload = PaymentTransaction::query()->where('event', 'charge.dispute.create')->sole()->payload;

    expect(json_encode($payload))->not->toContain('AUTH_reusable')
        ->not->toContain('ama@example.com')
        ->and($payload['data']['id'])->toBe(77);
});

test('a paystack checkout no webhook settled is confirmed by the scheduled check', function (): void {
    $payment = startPaystackCheckout($this->order);
    Http::fake(['api.paystack.co/transaction/verify/*' => Http::response([
        'status' => true, 'message' => 'Verified', 'data' => paystackCharge($payment)['data'],
    ])]);
    $this->travel(11)->minutes();

    $this->artisan('payments:settle-requests')->assertSuccessful();

    expect($payment->refresh()->status)->toBe(PaymentAttemptStatus::Success)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
});
