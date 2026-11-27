<?php

declare(strict_types=1);

use App\Actions\CreateOrder;
use App\Actions\MarkOrderPaid;
use App\Enums\MobileMoneyNetwork;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    configureMoolre(['base_url' => 'https://sandbox.moolre.com']);

    $this->seed(RoleSeeder::class);

    $this->business = Business::factory()->create(['currency' => 'GHS', 'country' => 'GH']);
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

function fakeMoolrePrompt(): void
{
    Http::fake([
        'sandbox.moolre.com/open/transact/payment' => Http::response(['status' => 1, 'code' => 'TR099', 'message' => 'Prompt sent']),
    ]);
}

function fakeMoolreRequestStatus(int $txstatus): void
{
    Http::fake([
        'sandbox.moolre.com/open/transact/status' => Http::response([
            'status' => 1, 'code' => 'SS01', 'message' => 'Status',
            'data' => ['txstatus' => $txstatus, 'amount' => '300.00', 'transactionid' => '31772290'],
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
    fakeMoolrePrompt();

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

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://sandbox.moolre.com/open/transact/payment'
        && $request['amount'] === '300.00'
        && $request['currency'] === 'GHS'
        && $request['externalref'] === $payment->reference
        && $request['channel'] === 'MTN'
        && $request['payer'] === '0551234567');
});

test('a prompt replaces an unfinished checkout, and only one prompt can wait at a time', function (): void {
    $checkout = $this->order->payments()->create([
        'business_id' => $this->business->id,
        'reference' => 'SH-checkout',
        'provider' => PaymentProvider::Moolre,
        'amount' => $this->order->total,
        'currency' => 'GHS',
        'status' => PaymentAttemptStatus::Pending,
    ]);
    fakeMoolrePrompt();

    sendPaymentRequest($this->staff, $this->order);
    sendPaymentRequest($this->staff, $this->order);

    expect($checkout->refresh()->status)->toBe(PaymentAttemptStatus::Abandoned)
        ->and($this->order->payments()->where('status', PaymentAttemptStatus::Pending)->count())->toBe(1)
        ->and(session('inertia.flash_data.toast.type'))->toBe('error');

    $this->travel(4)->minutes();
    fakeMoolreRequestStatus(2);
    fakeMoolrePrompt();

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
    'online payments switched off' => fn () => configureMoolre(['enabled' => false]),
    'paystack is the active provider' => fn () => configurePaystack(),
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

test('a prompt Moolre refuses is marked failed and staff see why', function (): void {
    Http::fake([
        'sandbox.moolre.com/open/transact/payment' => Http::response(['status' => 0, 'code' => 'TP03', 'message' => 'Invalid phone number']),
    ]);

    sendPaymentRequest($this->staff, $this->order);

    expect($this->order->payments()->sole()->status)->toBe(PaymentAttemptStatus::Failed)
        ->and(session('inertia.flash_data.toast'))->toMatchArray(['type' => 'error', 'message' => 'Invalid phone number']);
});

test('the webhook marks the order paid once the customer approves the prompt', function (): void {
    fakeMoolrePrompt();
    sendPaymentRequest($this->staff, $this->order);
    $payment = $this->order->payments()->sole();

    $raw = json_encode(['event' => 'payment.succeeded', 'event_id' => 'evt_1', 'data' => [
        'txstatus' => 1, 'externalref' => $payment->reference, 'amount' => '300.00', 'transactionid' => '1',
    ]], JSON_THROW_ON_ERROR);
    $timestamp = now()->getTimestamp();

    $this->call('POST', route('webhooks.moolre'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_MOOLRE_EVENT_ID' => 'evt_1',
        'HTTP_X_MOOLRE_SIGNATURE' => 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$raw, 'whsec'),
    ], $raw)->assertOk();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($this->order->payment_method)->toBe(PaymentMethod::MobileMoney);
});

test('the order page shows the waiting prompt, then settles it with Moolre once the window passes', function (): void {
    fakeMoolrePrompt();
    sendPaymentRequest($this->staff, $this->order);

    $this->actingAs($this->staff)->get(route('orders.show', $this->order))
        ->assertInertia(fn (Assert $page) => $page
            ->where('paymentRequest.waiting.phone', '+233551234567')
            ->where('paymentRequest.waiting.network', 'MTN MoMo')
            ->where('paymentRequest.test_mode', true)
            ->where('actions.can_request_payment', false));

    $this->travel(4)->minutes();
    fakeMoolreRequestStatus(1);

    $this->actingAs($this->staff)->get(route('orders.show', $this->order))
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.payment_status', PaymentStatus::Paid->value)
            ->where('paymentRequest.waiting', null)
            ->where('actions.can_request_payment', false));
});

test('a prompt Moolre never resolved is left behind so staff can send another', function (): void {
    fakeMoolrePrompt();
    sendPaymentRequest($this->staff, $this->order);

    $this->travel(4)->minutes();
    fakeMoolreRequestStatus(0);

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

test('a declined prompt is sent to Moolre once, so staff see the real reason', function (): void {
    Http::fake([
        'sandbox.moolre.com/open/transact/payment' => Http::response(['status' => 0, 'code' => 'TP09', 'message' => 'Declined by the network.']),
    ]);

    sendPaymentRequest($this->staff, $this->order);

    Http::assertSentCount(1);
    expect(session('inertia.flash_data.toast.message'))->toBe('Declined by the network.');
});

test('a prompt Moolre answers as still pending stays waiting instead of failing', function (): void {
    Http::fake([
        'sandbox.moolre.com/open/transact/payment' => Http::response(['status' => 0, 'code' => 'TP18', 'message' => 'Network timeout']),
    ]);

    sendPaymentRequest($this->staff, $this->order);

    expect($this->order->payments()->sole()->status)->toBe(PaymentAttemptStatus::Pending)
        ->and(session('inertia.flash_data.toast.type'))->toBe('success');
});

test('a number that needs a one-time code is refused with a way forward', function (): void {
    Http::fake([
        'sandbox.moolre.com/open/transact/payment' => Http::response(['status' => 0, 'code' => 'TP14', 'message' => 'Verify phone number']),
    ]);

    sendPaymentRequest($this->staff, $this->order);

    $payment = $this->order->payments()->sole();

    expect($payment->status)->toBe(PaymentAttemptStatus::Failed)
        ->and($payment->metadata['error'])->toBe('otp_required')
        ->and(session('inertia.flash_data.toast'))->toMatchArray([
            'type' => 'error',
            'message' => 'This number needs a one-time code to pay. Share the order link so the customer can pay from their phone.',
        ]);
});

test('expired prompts are settled on a schedule even when nobody opens the order', function (): void {
    fakeMoolrePrompt();
    sendPaymentRequest($this->staff, $this->order);

    $this->travel(4)->minutes();
    fakeMoolreRequestStatus(1);

    $this->artisan('payments:settle-requests')->assertSuccessful();

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
});

test('staff are not offered a mobile money prompt while paystack is the active provider', function (): void {
    configurePaystack();

    $this->actingAs($this->staff)->get(route('orders.show', $this->order))
        ->assertInertia(fn (Assert $page) => $page->where('actions.can_request_payment', false));
});
