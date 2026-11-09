<?php

declare(strict_types=1);

use App\Actions\CreateOrder;
use App\Actions\ExpireOrder;
use App\Actions\MarkOrderPaid;
use App\Actions\Paystack\DisableTestKeysInProduction;
use App\Enums\OrderStatus;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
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
    config([
        'services.paystack.secret_key' => 'sk_test_secret',
        'services.paystack.base_url' => 'https://api.paystack.co',
        'services.paystack.customer_email_domain' => 'customers.test',
    ]);

    $this->business = Business::factory()->create(['currency' => 'GHS']);
    $this->business->forceFill(['paystack_subaccount_code' => 'ACCT_kofi'])->save();

    $variation = Product::factory()->for($this->business)->create(['price' => '150.00'])->variations()->sole();

    $this->order = app(CreateOrder::class)->handle(
        $this->business,
        ['name' => 'Ama', 'phone' => '024 123 4567'],
        [['product_variation_id' => $variation->id, 'quantity' => 2]],
        [],
        PaymentMethod::Cash,
    );
});

function fakePaystackCheckout(): void
{
    Http::fake([
        'api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => ['authorization_url' => 'https://checkout.paystack.com/abc123', 'access_code' => 'abc123'],
        ]),
    ]);
}

function startCheckout(Order $order): Payment
{
    fakePaystackCheckout();

    test()->post(route('public-orders.payments.store', $order->public_token))
        ->assertRedirect('https://checkout.paystack.com/abc123');

    return $order->payments()->where('status', PaymentAttemptStatus::Pending)->sole();
}

/**
 * @return array<string, mixed>
 */
function paystackCharge(Payment $payment, array $overrides = []): array
{
    return [
        'id' => 4099260516,
        'status' => 'success',
        'reference' => $payment->reference,
        'amount' => 30000,
        'currency' => 'GHS',
        'channel' => 'mobile_money',
        ...$overrides,
    ];
}

function sendWebhook(array $body, ?string $secret = 'sk_test_secret'): Illuminate\Testing\TestResponse
{
    $raw = json_encode($body, JSON_THROW_ON_ERROR);

    return test()->call(
        'POST',
        route('webhooks.paystack'),
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $raw, (string) $secret),
        ],
        $raw,
    );
}

test('paying starts a Paystack checkout that settles into the business subaccount', function (): void {
    $payment = startCheckout($this->order);

    expect($payment->status)->toBe(PaymentAttemptStatus::Pending)
        ->and($payment->amount)->toBe('300.00')
        ->and($payment->currency)->toBe('GHS')
        ->and($payment->provider)->toBe('paystack');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/transaction/initialize'
        && $request->hasHeader('Authorization', 'Bearer sk_test_secret')
        && $request['amount'] === 30000
        && $request['currency'] === 'GHS'
        && $request['reference'] === $payment->reference
        && $request['subaccount'] === 'ACCT_kofi'
        && $request['bearer'] === 'subaccount'
        && $request['channels'] === ['mobile_money', 'card']
        && $request['email'] === '233241234567@customers.test'
        && $request['callback_url'] === route('public-orders.payments.callback', $this->order->public_token));
});

test('starting a new checkout abandons the previous unfinished one', function (): void {
    $first = startCheckout($this->order);
    $second = startCheckout($this->order);

    expect($first->refresh()->status)->toBe(PaymentAttemptStatus::Abandoned)
        ->and($second->status)->toBe(PaymentAttemptStatus::Pending)
        ->and($second->reference)->not->toBe($first->reference);
});

test('online payment is refused when the shop has no payout set up or the order cannot be paid', function (Closure $prepare): void {
    $prepare($this->order);
    Http::fake();

    $this->from(route('public-orders.show', $this->order->public_token))
        ->post(route('public-orders.payments.store', $this->order->public_token))
        ->assertRedirect(route('public-orders.show', $this->order->public_token));

    expect(session('inertia.flash_data.toast.type'))->toBe('error')
        ->and($this->order->payments()->exists())->toBeFalse();
    Http::assertNothingSent();
})->with([
    'no payout account' => fn (Order $order) => $order->business->forceFill(['paystack_subaccount_code' => null])->save(),
    'already paid' => fn (Order $order) => app(MarkOrderPaid::class)->handle($order),
]);

test('a Paystack error while starting checkout is shown to the customer', function (): void {
    Http::fake(['api.paystack.co/*' => Http::response(['status' => false, 'message' => 'Invalid subaccount'], 400)]);

    $this->from(route('public-orders.show', $this->order->public_token))
        ->post(route('public-orders.payments.store', $this->order->public_token))
        ->assertRedirect(route('public-orders.show', $this->order->public_token));

    expect(session('inertia.flash_data.toast'))->toBe(['type' => 'error', 'message' => 'Invalid subaccount'])
        ->and($this->order->payments()->sole()->status)->toBe(PaymentAttemptStatus::Failed);
});

test('returning from checkout verifies with Paystack and marks the order paid', function (): void {
    $payment = startCheckout($this->order);
    Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => paystackCharge($payment)])]);

    $this->get(route('public-orders.payments.callback', [$this->order->public_token, 'reference' => $payment->reference]))
        ->assertRedirect(route('public-orders.show', $this->order->public_token));

    $payment->refresh();
    $this->order->refresh();

    expect($payment->status)->toBe(PaymentAttemptStatus::Success)
        ->and($payment->method)->toBe(PaymentMethod::MobileMoney)
        ->and($payment->provider_transaction_id)->toBe('4099260516')
        ->and($payment->paid_at)->not->toBeNull()
        ->and($this->order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($this->order->status)->toBe(OrderStatus::Confirmed)
        ->and($this->order->payment_method)->toBe(PaymentMethod::MobileMoney)
        ->and(PaymentTransaction::query()->sole()->event)->toBe('callback.verify')
        ->and(session('inertia.flash_data.toast.type'))->toBe('success');
});

test('the callback query string alone never marks an order paid', function (): void {
    $payment = startCheckout($this->order);
    Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => paystackCharge($payment, ['status' => 'abandoned'])])]);

    $this->get(route('public-orders.payments.callback', [$this->order->public_token, 'reference' => $payment->reference, 'status' => 'success']));

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Pending)
        ->and($payment->refresh()->status)->toBe(PaymentAttemptStatus::Abandoned);
});

test('a reference from another order is ignored by the callback', function (): void {
    $otherOrder = Order::factory()->for($this->business)->create();
    $foreign = Payment::factory()->for($otherOrder)->create();
    Http::fake();

    $this->get(route('public-orders.payments.callback', [$this->order->public_token, 'reference' => $foreign->reference]))
        ->assertRedirect(route('public-orders.show', $this->order->public_token));

    Http::assertNothingSent();
});

test('a signed charge.success webhook marks the order paid', function (): void {
    $payment = startCheckout($this->order);

    sendWebhook(['event' => 'charge.success', 'data' => paystackCharge($payment)])->assertOk();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and(PaymentTransaction::query()->sole())
        ->event->toBe('charge.success')
        ->payment_id->toBe($payment->id)
        ->processed_at->not->toBeNull();
});

test('an order left to pay online records the channel the customer actually used', function (): void {
    $this->order->update(['payment_method' => PaymentMethod::Online]);
    $payment = startCheckout($this->order);

    sendWebhook(['event' => 'charge.success', 'data' => paystackCharge($payment, ['channel' => 'card'])])->assertOk();

    expect($this->order->refresh()->payment_method)->toBe(PaymentMethod::Card);
});

test('an unsigned or wrongly signed webhook is rejected and changes nothing', function (?string $secret): void {
    $payment = startCheckout($this->order);

    sendWebhook(['event' => 'charge.success', 'data' => paystackCharge($payment)], $secret)->assertUnauthorized();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Pending)
        ->and(PaymentTransaction::query()->exists())->toBeFalse();
})->with(['wrong secret' => 'not-the-secret', 'no signature' => null]);

test('the webhook and the callback together still count the payment once', function (): void {
    Notification::fake();
    $payment = startCheckout($this->order);
    Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => paystackCharge($payment)])]);

    sendWebhook(['event' => 'charge.success', 'data' => paystackCharge($payment)])->assertOk();
    sendWebhook(['event' => 'charge.success', 'data' => paystackCharge($payment)])->assertOk();
    $this->get(route('public-orders.payments.callback', [$this->order->public_token, 'reference' => $payment->reference]));

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($payment->refresh()->requires_refund)->toBeFalse()
        ->and(PaymentTransaction::query()->count())->toBe(3);

    Notification::assertSentOnDemandTimes(OrderPaymentReceived::class, 1);
});

test('money that does not match the order is flagged for refund instead of marking it paid', function (array $overrides): void {
    $payment = startCheckout($this->order);

    Notification::fake();

    sendWebhook(['event' => 'charge.success', 'data' => paystackCharge($payment, $overrides)])->assertOk();

    Notification::assertNothingSent();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Pending)
        ->and($payment->refresh()->status)->toBe(PaymentAttemptStatus::Success)
        ->and($payment->requires_refund)->toBeTrue();
})->with([
    'wrong amount' => [['amount' => 100]],
    'wrong currency' => [['currency' => 'NGN']],
]);

test('a payment for an order that closed meanwhile is flagged for refund', function (): void {
    $payment = startCheckout($this->order);
    $this->order->update(['status' => OrderStatus::Expired]);

    sendWebhook(['event' => 'charge.success', 'data' => paystackCharge($payment)])->assertOk();

    expect($payment->refresh()->requires_refund)->toBeTrue()
        ->and($payment->metadata['refund_reason'])->toContain('Only open, unpaid orders')
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Expired);
});

test('webhooks for unknown references or other events are recorded for later', function (): void {
    sendWebhook(['event' => 'charge.success', 'data' => ['reference' => 'NOT-OURS', 'status' => 'success']])->assertOk();
    sendWebhook(['event' => 'transfer.success', 'data' => ['reference' => 'TRF-1']])->assertOk();

    expect(PaymentTransaction::query()->pluck('event')->sort()->values()->all())->toBe(['charge.success', 'transfer.success'])
        ->and(PaymentTransaction::query()->whereNull('payment_id')->count())->toBe(2);
});

test('an order is not expired while a checkout is in progress', function (): void {
    startCheckout($this->order);
    $this->travel(Order::UNTOUCHED_HOLD_HOURS)->hours();
    $this->order->payments()->update(['created_at' => now()->subMinutes(5)]);

    expect(app(ExpireOrder::class)->handle($this->order))->toBeFalse()
        ->and(Order::query()->dueToExpire()->exists())->toBeFalse();

    $this->order->payments()->update(['created_at' => now()->subMinutes(Order::PAYMENT_GRACE_MINUTES + 1)]);

    expect(app(ExpireOrder::class)->handle($this->order))->toBeTrue();
});

test('the order page offers online payment only when the shop can take it', function (): void {
    $this->get(route('public-orders.show', $this->order->public_token))
        ->assertInertia(fn (Assert $page): Assert => $page->where('order.can_pay_online', true));

    $this->business->forceFill(['paystack_subaccount_code' => null])->save();

    $this->get(route('public-orders.show', $this->order->public_token))
        ->assertInertia(fn (Assert $page): Assert => $page->where('order.can_pay_online', false));
});

test('a confirmed online payment texts the customer a receipt with their order link', function (): void {
    Notification::fake();
    $payment = startCheckout($this->order);

    sendWebhook(['event' => 'charge.success', 'data' => paystackCharge($payment)])->assertOk();

    Notification::assertSentOnDemand(
        OrderPaymentReceived::class,
        fn (OrderPaymentReceived $notification, array $channels, AnonymousNotifiable $notifiable): bool => $channels === ['sms']
            && $notifiable->routes === ['sms' => $this->order->customer->phone]
            && $notification->toSms($notifiable)->content === "{$this->business->name}: payment of GHS 300.00 received for order #1001. Track & chat: ".route('public-orders.show', $this->order->public_token),
    );
});

test('test keys are dropped in production so no test payment can be taken', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    config(['services.paystack.public_key' => 'pk_test_public']);

    app(DisableTestKeysInProduction::class)->handle();

    expect(config('services.paystack.secret_key'))->toBeNull()
        ->and(config('services.paystack.public_key'))->toBeNull()
        ->and($this->business->acceptsOnlinePayments())->toBeFalse();

    $this->postJson(route('webhooks.paystack'), ['event' => 'charge.success'], ['x-paystack-signature' => hash_hmac('sha512', '{}', 'sk_test_secret')])
        ->assertUnauthorized();
});

test('test keys keep working outside production and live keys are kept in production', function (string $environment, string $key): void {
    app()->detectEnvironment(fn (): string => $environment);
    config(['services.paystack.secret_key' => $key, 'services.paystack.public_key' => null]);

    app(DisableTestKeysInProduction::class)->handle();

    expect(config('services.paystack.secret_key'))->toBe($key);
})->with([
    'test key locally' => ['local', 'sk_test_secret'],
    'live key in production' => ['production', 'sk_live_secret'],
]);
