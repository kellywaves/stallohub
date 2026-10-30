<?php

declare(strict_types=1);

use App\Actions\CreateOrder;
use App\Actions\MarkOrderPaid;
use App\Enums\MobileMoneyNetwork;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config([
        'services.paystack.secret_key' => 'sk_test_secret',
        'services.paystack.base_url' => 'https://api.paystack.co',
        'services.paystack.customer_email_domain' => 'customers.test',
    ]);

    $this->seed(RoleSeeder::class);

    $this->business = Business::factory()->create(['currency' => 'GHS', 'country' => 'GH']);
    $this->business->forceFill(['paystack_subaccount_code' => 'ACCT_kofi'])->save();
    $this->staff = paymentRequestMember($this->business, Role::STAFF);

    $variation = Product::factory()->for($this->business)->create(['price' => '150.00'])->variations()->sole();

    $this->order = app(CreateOrder::class)->handle(
        $this->business,
        ['name' => 'Ama', 'phone' => '024 123 4567'],
        [['product_variation_id' => $variation->id, 'quantity' => 2]],
        [],
        PaymentMethod::Cash,
    );
});

function paymentRequestMember(Business $business, ?string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    if ($role !== null) {
        setPermissionsTeamId($business->id);
        $user->assignRole($role);
        setPermissionsTeamId(null);
    }

    return $user;
}

function fakePaystackPrompt(): void
{
    Http::fake([
        'api.paystack.co/charge' => Http::response([
            'status' => true,
            'message' => 'Charge attempted',
            'data' => ['reference' => 'ignored', 'status' => 'pay_offline', 'display_text' => 'Please complete authorization process on your mobile phone'],
        ]),
    ]);
}

function sendPaymentRequest(User $user, Order $order, array $overrides = []): Illuminate\Testing\TestResponse
{
    return test()->actingAs($user)
        ->from(route('orders.show', $order))
        ->post(route('orders.payment-request.store', $order), ['phone' => '055 123 4567', 'network' => 'mtn', ...$overrides]);
}

test('staff send a mobile money prompt for the order total to the phone they confirmed', function (): void {
    fakePaystackPrompt();

    sendPaymentRequest($this->staff, $this->order)->assertRedirect(route('orders.show', $this->order));

    $payment = $this->order->payments()->sole();

    expect($payment->status)->toBe(PaymentAttemptStatus::Pending)
        ->and($payment->amount)->toBe('300.00')
        ->and($payment->metadata['payment_request'])->toBe([
            'phone' => '+233551234567',
            'network' => 'mtn',
            'requested_by' => $this->staff->id,
        ])
        ->and($this->order->customer->refresh()->phone)->toBe('+233241234567')
        ->and(session('inertia.flash_data.toast.type'))->toBe('success');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/charge'
        && $request['amount'] === 30000
        && $request['currency'] === 'GHS'
        && $request['reference'] === $payment->reference
        && $request['subaccount'] === 'ACCT_kofi'
        && $request['bearer'] === 'subaccount'
        && $request['email'] === '233241234567@customers.test'
        && $request['mobile_money'] === ['phone' => '0551234567', 'provider' => 'mtn']);
});

test('a prompt replaces an unfinished checkout, and only one prompt can wait at a time', function (): void {
    $checkout = $this->order->payments()->create([
        'business_id' => $this->business->id,
        'reference' => 'SH-checkout',
        'provider' => Payment::PROVIDER_PAYSTACK,
        'amount' => $this->order->total,
        'currency' => 'GHS',
        'status' => PaymentAttemptStatus::Pending,
    ]);
    fakePaystackPrompt();

    sendPaymentRequest($this->staff, $this->order);
    sendPaymentRequest($this->staff, $this->order);

    expect($checkout->refresh()->status)->toBe(PaymentAttemptStatus::Abandoned)
        ->and($this->order->payments()->where('status', PaymentAttemptStatus::Pending)->count())->toBe(1)
        ->and(session('inertia.flash_data.toast.type'))->toBe('error');

    $this->travel(4)->minutes();
    Http::fake([
        'api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'failed']]),
        'api.paystack.co/charge' => Http::response(['status' => true, 'data' => ['status' => 'pay_offline']]),
    ]);

    sendPaymentRequest($this->staff, $this->order);

    expect($this->order->payments()->where('status', PaymentAttemptStatus::Pending)->count())->toBe(1)
        ->and(session('inertia.flash_data.toast.type'))->toBe('success');
});

test('a prompt is refused when the order cannot be paid online', function (Closure $prepare): void {
    $prepare($this->order);
    Http::fake();

    sendPaymentRequest($this->staff, $this->order)->assertRedirect(route('orders.show', $this->order));

    expect(session('inertia.flash_data.toast.type'))->toBe('error')
        ->and($this->order->payments()->exists())->toBeFalse();
    Http::assertNothingSent();
})->with([
    'no payout account' => fn (Order $order) => $order->business->forceFill(['paystack_subaccount_code' => null])->save(),
    'already paid' => fn (Order $order) => app(MarkOrderPaid::class)->handle($order),
]);

test('members who cannot update orders cannot send a prompt', function (): void {
    Http::fake();

    sendPaymentRequest(paymentRequestMember($this->business, null), $this->order)->assertForbidden();

    Http::assertNothingSent();
});

test('the phone must be a Ghana mobile number and the network a known one', function (): void {
    Http::fake();

    sendPaymentRequest($this->staff, $this->order, ['phone' => '123', 'network' => 'mpesa'])
        ->assertSessionHasErrors(['phone', 'network']);

    Http::assertNothingSent();
});

test('a prompt Paystack refuses is marked failed and staff see why', function (): void {
    Http::fake([
        'api.paystack.co/charge' => Http::response(['status' => false, 'message' => 'Charge attempted', 'data' => ['status' => 'failed', 'message' => 'Invalid phone number']], 400),
    ]);

    sendPaymentRequest($this->staff, $this->order);

    expect($this->order->payments()->sole()->status)->toBe(PaymentAttemptStatus::Failed)
        ->and(session('inertia.flash_data.toast'))->toMatchArray(['type' => 'error', 'message' => 'Invalid phone number']);
});

test('the webhook marks the order paid once the customer approves the prompt', function (): void {
    fakePaystackPrompt();
    sendPaymentRequest($this->staff, $this->order);
    $payment = $this->order->payments()->sole();

    $raw = json_encode(['event' => 'charge.success', 'data' => [
        'id' => 1, 'status' => 'success', 'reference' => $payment->reference,
        'amount' => 30000, 'currency' => 'GHS', 'channel' => 'mobile_money',
    ]], JSON_THROW_ON_ERROR);

    $this->call('POST', route('webhooks.paystack'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $raw, 'sk_test_secret'),
    ], $raw)->assertOk();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($this->order->payment_method)->toBe(PaymentMethod::MobileMoney);
});

test('the order page shows the waiting prompt, then settles it with Paystack once the window passes', function (): void {
    fakePaystackPrompt();
    sendPaymentRequest($this->staff, $this->order);

    $this->actingAs($this->staff)->get(route('orders.show', $this->order))
        ->assertInertia(fn (Assert $page) => $page
            ->where('paymentRequest.waiting.phone', '+233551234567')
            ->where('paymentRequest.waiting.network', 'MTN MoMo')
            ->where('paymentRequest.waiting.display_text', 'Please complete authorization process on your mobile phone')
            ->where('paymentRequest.test_mode', true)
            ->where('actions.can_request_payment', false));

    $this->travel(4)->minutes();
    Http::fake([
        'api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => [
            'id' => 1, 'status' => 'success', 'amount' => 30000, 'currency' => 'GHS', 'channel' => 'mobile_money',
        ]]),
    ]);

    $this->actingAs($this->staff)->get(route('orders.show', $this->order))
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.payment_status', PaymentStatus::Paid->value)
            ->where('paymentRequest.waiting', null)
            ->where('actions.can_request_payment', false));
});

test('a prompt Paystack never resolved is left behind so staff can send another', function (): void {
    fakePaystackPrompt();
    sendPaymentRequest($this->staff, $this->order);

    $this->travel(4)->minutes();
    Http::fake([
        'api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'ongoing']]),
    ]);

    $this->actingAs($this->staff)->get(route('orders.show', $this->order))
        ->assertInertia(fn (Assert $page) => $page
            ->where('paymentRequest.waiting', null)
            ->where('actions.can_request_payment', true));

    expect($this->order->payments()->sole()->status)->toBe(PaymentAttemptStatus::Abandoned);
});

test('the network is guessed from the number prefix', function (string $phone, ?MobileMoneyNetwork $network): void {
    expect(MobileMoneyNetwork::guessFromPhone($phone))->toBe($network);
})->with([
    'MTN' => ['+233241234567', MobileMoneyNetwork::Mtn],
    'Telecel' => ['+233201234567', MobileMoneyNetwork::Telecel],
    'AirtelTigo' => ['+233261234567', MobileMoneyNetwork::AirtelTigo],
    'not Ghana' => ['+2348031234567', null],
]);

test('a declined prompt is sent to Paystack once, so staff see the real reason', function (): void {
    Http::fake([
        'api.paystack.co/charge' => Http::response(['status' => false, 'message' => 'Charge attempted', 'data' => [
            'status' => 'failed',
            'message' => 'Declined. Please use the test mobile money number since you are doing a test transaction.',
        ]], 400),
    ]);

    sendPaymentRequest($this->staff, $this->order);

    Http::assertSentCount(1);
    expect(session('inertia.flash_data.toast.message'))
        ->toBe('Declined. Please use the test mobile money number since you are doing a test transaction.');
});

test('a prompt Paystack approves straight away marks the order paid without waiting for the webhook', function (): void {
    Http::fake([
        'api.paystack.co/charge' => Http::response(['status' => true, 'message' => 'Charge attempted', 'data' => ['status' => 'success']]),
        'api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => [
            'id' => 1, 'status' => 'success', 'amount' => 30000, 'currency' => 'GHS', 'channel' => 'mobile_money',
        ]]),
    ]);

    sendPaymentRequest($this->staff, $this->order);

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($this->order->payments()->sole()->status)->toBe(PaymentAttemptStatus::Success)
        ->and(session('inertia.flash_data.toast.type'))->toBe('success');
});

test('a number that needs a one-time code is refused with a way forward', function (): void {
    Http::fake([
        'api.paystack.co/charge' => Http::response(['status' => true, 'message' => 'Charge attempted', 'data' => [
            'status' => 'send_otp', 'display_text' => 'Please enter the OTP sent to your phone',
        ]]),
    ]);

    sendPaymentRequest($this->staff, $this->order);

    expect($this->order->payments()->sole()->status)->toBe(PaymentAttemptStatus::Failed)
        ->and(session('inertia.flash_data.toast'))->toMatchArray([
            'type' => 'error',
            'message' => 'This number needs a one-time code to pay. Share the order link so the customer can pay from their phone.',
        ]);
});

test('expired prompts are settled on a schedule even when nobody opens the order', function (): void {
    fakePaystackPrompt();
    sendPaymentRequest($this->staff, $this->order);

    $this->travel(4)->minutes();
    Http::fake([
        'api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => [
            'id' => 1, 'status' => 'success', 'amount' => 30000, 'currency' => 'GHS', 'channel' => 'mobile_money',
        ]]),
    ]);

    $this->artisan('payments:settle-requests')->assertSuccessful();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
});
