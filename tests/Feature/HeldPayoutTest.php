<?php

declare(strict_types=1);

use App\Actions\AdvanceFulfillment;
use App\Actions\CalculatePayoutBreakdown;
use App\Actions\CreateOrder;
use App\Actions\MarkOrderPaid;
use App\Actions\ReleaseOrderPayout;
use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Models\Business;
use App\Models\Order;
use App\Models\OrderPayout;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ConfirmOrderReceipt;
use App\Notifications\OrderPayoutDisputed;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    configureMoolre();
    config([
        'services.payouts.commission_percent' => 5,
        'services.moolre.fee_percent' => 1.5,
        'services.moolre.transfer_fee' => '1.00',
    ]);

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

/**
 * Pays the order online through Moolre's webhook so its payout is held.
 */
function payOrderOnline(Order $order): void
{
    $payment = startMoolreCheckout($order);
    sendMoolreWebhook(moolreCallback($payment, eventId: 'evt_'.$payment->id))->assertOk();
}

/**
 * Moves the order one fulfillment step at a time until it is delivered.
 */
function deliverOrder(Order $order): void
{
    while ($order->refresh()->fulfillment_status !== App\Enums\FulfillmentStatus::Delivered) {
        app(AdvanceFulfillment::class)->handle($order, $order->fulfillment_status->next());
    }
}

/**
 * Delivers the order and returns the confirmation code texted to the customer.
 */
function deliverAndGetReceiptCode(Order $order): string
{
    Notification::fake();
    deliverOrder($order);

    $code = null;
    Notification::assertSentTo(new AnonymousNotifiable, ConfirmOrderReceipt::class, function (ConfirmOrderReceipt $notification) use (&$code): bool {
        $code = $notification->code;

        return true;
    });

    return (string) $code;
}

test('a confirmed online payment holds the vendors net', function (): void {
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment))->assertOk();

    expect($this->order->refresh()->payout)
        ->status->toBe(OrderPayoutStatus::Held)
        ->provider->toBe(PaymentProvider::Moolre)
        ->payment_id->toBe($payment->id)
        ->business_id->toBe($this->business->id)
        ->gross->toBe('300.00')
        ->commission->toBe('15.00')
        ->fee->toBe('5.50')
        ->net->toBe('279.50')
        ->release_due_at->toBeNull();
});

test('the fee rounds up to the pesewa', function (): void {
    config(['services.paystack.fee_percent' => 1.95, 'services.paystack.transfer_fee' => '0', 'services.payouts.commission_percent' => 0]);

    expect(app(CalculatePayoutBreakdown::class)->handle('100.01', PaymentProvider::Paystack))->toBe([
        'gross' => '100.01',
        'commission' => '0.00',
        'fee' => '1.96',
        'net' => '98.05',
    ]);
});

test('the net is never below zero', function (): void {
    config(['services.moolre.transfer_fee' => '5.00']);

    expect(app(CalculatePayoutBreakdown::class)->handle('2.00', PaymentProvider::Moolre)['net'])->toBe('0.00');
});

test('a payment flagged for refund holds nothing', function (): void {
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment, ['amount' => '100.00']))->assertOk();

    expect($payment->refresh()->requires_refund)->toBeTrue()
        ->and(OrderPayout::query()->count())->toBe(0);
});

test('orders marked paid by staff hold nothing', function (): void {
    app(MarkOrderPaid::class)->handle($this->order);

    expect(OrderPayout::query()->count())->toBe(0);
});

test('a duplicate webhook still holds one payout', function (): void {
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment))->assertOk();
    sendMoolreWebhook(moolreCallback($payment, eventId: 'evt_2'))->assertOk();

    expect(OrderPayout::query()->count())->toBe(1);
});

test('marking an online-paid order delivered starts the waiting period and texts the customer', function (): void {
    payOrderOnline($this->order);
    Notification::fake();

    deliverOrder($this->order);

    $payout = $this->order->payout->refresh();
    expect($payout->delivered_at?->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and($payout->release_due_at?->toDateTimeString())->toBe(now()->addDays(3)->toDateTimeString());
    Notification::assertSentTo(
        new AnonymousNotifiable,
        ConfirmOrderReceipt::class,
        fn (ConfirmOrderReceipt $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes === ['sms' => $this->order->customer->phone],
    );
});

test('marking a cash on delivery order delivered changes nothing', function (): void {
    app(App\Actions\ConfirmOrder::class)->handle($this->order);
    Notification::fake();

    deliverOrder($this->order);

    expect(OrderPayout::query()->count())->toBe(0);
    Notification::assertNothingSentTo(new AnonymousNotifiable);
});

test('the customer confirms receipt with the code from their text message', function (): void {
    payOrderOnline($this->order);
    $code = deliverAndGetReceiptCode($this->order);

    $this->post(route('public-orders.receipt.store', $this->order->public_token), ['code' => $code])->assertRedirect();

    expect($this->order->payout->refresh()->confirmed_at)->not->toBeNull();
});

test('the shared order link alone cannot confirm receipt', function (?string $code): void {
    payOrderOnline($this->order);
    deliverAndGetReceiptCode($this->order);

    $this->post(route('public-orders.receipt.store', $this->order->public_token), ['code' => $code]);

    expect($this->order->payout->refresh()->confirmed_at)->toBeNull();
})->with(['no code' => [null], 'wrong code' => ['not-the-code']]);

test('the texted code is never shown on the order page itself', function (): void {
    payOrderOnline($this->order);
    $code = deliverAndGetReceiptCode($this->order);

    $this->get(route('public-orders.show', $this->order->public_token))
        ->assertDontSee($code)
        ->assertInertia(fn (Assert $page) => $page->where('receipt.can_confirm', false)->where('receipt.can_report', true));
});

test('confirming receipt before delivery is refused', function (): void {
    payOrderOnline($this->order);

    $this->post(route('public-orders.receipt.store', $this->order->public_token), ['code' => 'anything']);

    expect(session('inertia.flash_data.toast.type'))->toBe('error')
        ->and($this->order->payout->refresh()->confirmed_at)->toBeNull();
});

test('the customer reports a missing order and super-admins are told', function (): void {
    $this->seed(Database\Seeders\RoleSeeder::class);
    $admin = User::factory()->create();
    app(App\Actions\WithinBusinessScope::class)->handle(null, fn () => $admin->assignRole(Role::SUPER_ADMIN));
    $vendor = User::factory()->create();
    payOrderOnline($this->order);
    deliverOrder($this->order);
    Notification::fake();

    $this->post(route('public-orders.receipt.problem', $this->order->public_token), ['note' => 'Rider never came'])->assertRedirect();

    expect($this->order->payout->refresh())
        ->status->toBe(OrderPayoutStatus::Disputed)
        ->dispute_note->toBe('Rider never came')
        ->disputed_at->not->toBeNull();
    Notification::assertSentTo($admin, OrderPayoutDisputed::class);
    Notification::assertNotSentTo($vendor, OrderPayoutDisputed::class);
});

test('reporting after the waiting period is refused', function (): void {
    payOrderOnline($this->order);
    deliverOrder($this->order);
    $this->travel(3)->days();
    $this->travel(1)->minutes();

    $this->post(route('public-orders.receipt.problem', $this->order->public_token));

    expect($this->order->payout->refresh()->status)->toBe(OrderPayoutStatus::Held);
});

test('the order page offers confirmation only through the texted link while the payout waits', function (): void {
    payOrderOnline($this->order);

    $this->get(route('public-orders.show', $this->order->public_token))
        ->assertInertia(fn (Assert $page) => $page
            ->where('receipt.can_confirm', false)
            ->where('receipt.can_report', true)
            ->where('receipt.state', 'waiting'));

    $code = deliverAndGetReceiptCode($this->order);

    $this->get(route('public-orders.show', [$this->order->public_token, 'receipt' => $code]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('receipt.can_confirm', true)
            ->where('receipt.code', $code)
            ->where('receipt.report_until', now()->addDays(3)->startOfSecond()->toIso8601String()));
});

test('the dispute email leaves the customers note out', function (): void {
    payOrderOnline($this->order);
    $payout = $this->order->payout;
    $payout->update(['dispute_note' => '[Click here](https://evil.test)']);

    $mail = (new OrderPayoutDisputed($payout->refresh()))->toMail(new AnonymousNotifiable);

    expect(implode(' ', [...$mail->introLines, ...$mail->outroLines]))->not->toContain('evil.test');
});

test('orders without a held payout show no confirmation', function (): void {
    $this->get(route('public-orders.show', $this->order->public_token))
        ->assertInertia(fn (Assert $page) => $page->where('receipt', null));
});

/**
 * Gives the business a MoMo payout account and fakes a Moolre transfer that pays at once.
 */
function payableByMoolre(Business $business, array $transferResponse = []): void
{
    $business->forceFill([
        'payout_method' => App\Enums\PayoutMethod::MobileMoney,
        'payout_bank_name' => App\Enums\MobileMoneyNetwork::Mtn->label(),
        'payout_account_number' => '0241234567',
        'payout_account_name' => 'Kofi Mensah',
    ])->save();
    config(['services.moolre.private_key' => 'moolre-private']);

    Http::fake([
        'api.moolre.com/embed/link' => Http::response(['status' => 1, 'code' => 'POS09', 'data' => ['authorization_url' => 'https://pos.moolre.com/pay/abc123']]),
        'api.moolre.com/open/transact/transfer' => Http::response($transferResponse ?: [
            'status' => '1', 'code' => 'OBGH01', 'message' => ['Pay out Successful'], 'data' => ['txstatus' => 1, 'transactionid' => '32759150'],
        ]),
    ]);
}

function transfersSent(): int
{
    return Http::recorded(fn (Illuminate\Http\Client\Request $request): bool => str_ends_with($request->url(), '/open/transact/transfer'))->count();
}

test('confirming receipt pays the vendor straight away', function (): void {
    $this->seed(Database\Seeders\RoleSeeder::class);
    $owner = User::factory()->create();
    $this->business->members()->attach($owner);
    setPermissionsTeamId($this->business->id);
    $owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);
    payableByMoolre($this->business);
    payOrderOnline($this->order);
    $code = deliverAndGetReceiptCode($this->order);

    $this->post(route('public-orders.receipt.store', $this->order->public_token), ['code' => $code]);

    expect($this->order->payout->refresh())
        ->status->toBe(OrderPayoutStatus::Paid)
        ->provider_transfer_id->toBe('32759150')
        ->attempts->toBe(1)
        ->paid_at->not->toBeNull();
    expect(transfersSent())->toBe(1);
    Notification::assertSentTo($owner, App\Notifications\OrderPayoutPaid::class);
});

test('after the waiting period with no report the vendor is paid', function (): void {
    payableByMoolre($this->business);
    payOrderOnline($this->order);
    deliverAndGetReceiptCode($this->order);

    $this->travel(2)->days();
    $this->artisan('payouts:release-due')->assertSuccessful();
    expect($this->order->payout->refresh()->status)->toBe(OrderPayoutStatus::Held);

    $this->travel(1)->days();
    $this->artisan('payouts:release-due')->assertSuccessful();

    expect($this->order->payout->refresh()->status)->toBe(OrderPayoutStatus::Paid)
        ->and(transfersSent())->toBe(1);
});

test('a payout is never sent twice', function (): void {
    payableByMoolre($this->business, ['status' => '1', 'code' => 'TR01', 'message' => ['Processing'], 'data' => ['txstatus' => 0]]);
    payOrderOnline($this->order);
    $code = deliverAndGetReceiptCode($this->order);

    $this->post(route('public-orders.receipt.store', $this->order->public_token), ['code' => $code]);
    $this->post(route('public-orders.receipt.store', $this->order->public_token), ['code' => $code]);
    $this->travel(4)->days();
    $this->artisan('payouts:release-due')->assertSuccessful();
    app(ReleaseOrderPayout::class)->handle($this->order->payout->refresh());

    expect(transfersSent())->toBe(1)
        ->and($this->order->payout->refresh()->status)->toBe(OrderPayoutStatus::Releasing);
});

test('a disputed payout is not released by the scheduled job', function (): void {
    payableByMoolre($this->business);
    payOrderOnline($this->order);
    deliverAndGetReceiptCode($this->order);
    $this->post(route('public-orders.receipt.problem', $this->order->public_token));

    $this->travel(4)->days();
    $this->artisan('payouts:release-due')->assertSuccessful();

    expect($this->order->payout->refresh()->status)->toBe(OrderPayoutStatus::Disputed)
        ->and(transfersSent())->toBe(0);
});

test('a payout collected through moolre pays out through moolre after switching to paystack', function (): void {
    payableByMoolre($this->business);
    payOrderOnline($this->order);
    configurePaystack();

    app(ReleaseOrderPayout::class)->handle($this->order->payout);

    expect(transfersSent())->toBe(1)
        ->and($this->order->payout->refresh()->status)->toBe(OrderPayoutStatus::Paid);
    Http::assertNotSent(fn (Illuminate\Http\Client\Request $request): bool => str_contains($request->url(), 'paystack'));
});

test('a failed transfer is kept for an admin to retry', function (): void {
    payableByMoolre($this->business, ['status' => '0', 'code' => 'PY05', 'message' => ['Wallet balance too low'], 'data' => ['txstatus' => 2]]);
    payOrderOnline($this->order);
    Notification::fake();

    app(ReleaseOrderPayout::class)->handle($this->order->payout);

    expect($this->order->payout->refresh())
        ->status->toBe(OrderPayoutStatus::Failed)
        ->failure_reason->toBe('Wallet balance too low');
    Notification::assertNotSentTo(new AnonymousNotifiable, App\Notifications\OrderPayoutPaid::class);
});

test('a bank payout account is left for an admin to pay by hand', function (): void {
    payableByMoolre($this->business);
    $this->business->forceFill(['payout_method' => App\Enums\PayoutMethod::Bank, 'payout_bank_name' => 'GCB Bank'])->save();
    payOrderOnline($this->order);

    app(ReleaseOrderPayout::class)->handle($this->order->payout);

    expect($this->order->payout->refresh())
        ->status->toBe(OrderPayoutStatus::Failed)
        ->failure_reason->toBe('bank_manual')
        ->and(transfersSent())->toBe(0);
});

test('the delivery text goes to the number that paid, even if the vendor edits the customers phone', function (): void {
    $payment = startMoolreCheckout($this->order);
    sendMoolreWebhook(moolreCallback($payment, ['payer' => '233201112222']))->assertOk();
    $this->order->customer->update(['phone' => '+233559998888']);
    Notification::fake();

    deliverOrder($this->order);

    Notification::assertSentTo(
        new AnonymousNotifiable,
        ConfirmOrderReceipt::class,
        fn (ConfirmOrderReceipt $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes === ['sms' => '+233201112222'],
    );
    Notification::assertSentTimes(ConfirmOrderReceipt::class, 1);
});

test('without a payer number no confirmation code is made, but the customer is still told how to report a problem', function (?string $payer): void {
    $payment = startMoolreCheckout($this->order);
    sendMoolreWebhook(moolreCallback($payment, ['payer' => $payer]))->assertOk();
    Notification::fake();

    deliverOrder($this->order);

    expect($this->order->payout->refresh()->receipt_code_hash)->toBeNull();
    Notification::assertSentTo(
        new AnonymousNotifiable,
        ConfirmOrderReceipt::class,
        fn (ConfirmOrderReceipt $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notification->code === null
            && $notifiable->routes === ['sms' => $this->order->customer->phone]
            && ! str_contains($notification->toSms($notifiable)->content, 'receipt='),
    );
})->with(['no payer' => [null], 'not a phone number' => ['abc123456789xyz']]);

test('a card payer is told how to report a problem at the phone they typed at checkout, without a code', function (): void {
    configurePaystack();
    $variation = $this->business->products()->first()->variations()->sole();
    $order = app(App\Actions\PlaceStorefrontOrder::class)->handle(
        $this->business,
        ['name' => 'Esi', 'phone' => '0277000111'],
        [['product_variation_id' => $variation->id, 'quantity' => 1]],
        [],
        true,
    );
    startPaystackCheckout($order);
    $payment = $order->payments()->sole();
    sendPaystackWebhook(paystackCharge($payment, ['amount' => (int) round((float) $order->total * 100), 'channel' => 'card']))->assertOk();
    $order->customer->update(['phone' => '+233559998888']);
    Notification::fake();

    deliverOrder($order);

    Notification::assertSentTo(
        new AnonymousNotifiable,
        ConfirmOrderReceipt::class,
        fn (ConfirmOrderReceipt $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notification->code === null && $notifiable->routes === ['sms' => '+233277000111'],
    );
});

test('a payer number in international form is kept as is, whatever the business country', function (): void {
    $this->business->update(['country' => 'KE']);
    $payment = startMoolreCheckout($this->order);

    sendMoolreWebhook(moolreCallback($payment, ['payer' => '233201112222']))->assertOk();

    expect($this->order->payout->customer_phone)->toBe('+233201112222');
});

test('an order delivered before it was paid online still texts the customer when the payment lands', function (): void {
    app(App\Actions\ConfirmOrder::class)->handle($this->order);
    deliverOrder($this->order);
    Notification::fake();

    payOrderOnline($this->order);

    expect($this->order->payout->refresh()->delivered_at)->not->toBeNull();
    Notification::assertSentTo(new AnonymousNotifiable, ConfirmOrderReceipt::class);
});

test('the confirmation code is encrypted while it waits in the queue', function (): void {
    expect(new ConfirmOrderReceipt($this->order, 'secret-code'))->toBeInstanceOf(Illuminate\Contracts\Queue\ShouldBeEncrypted::class);
});

test('the order page does not leak the confirmation link to other sites', function (): void {
    $this->get(route('public-orders.show', $this->order->public_token))->assertHeader('Referrer-Policy', 'no-referrer');
});

test('a payout of nothing is settled without a transfer', function (): void {
    payableByMoolre($this->business);
    payOrderOnline($this->order);
    $this->order->payout->update(['net' => '0.00']);

    app(ReleaseOrderPayout::class)->handle($this->order->payout);

    expect($this->order->payout->refresh()->status)->toBe(OrderPayoutStatus::Paid)
        ->and(transfersSent())->toBe(0);
});

test('one payout that cannot be released does not stop the others', function (): void {
    payableByMoolre($this->business);
    payOrderOnline($this->order);
    deliverAndGetReceiptCode($this->order);
    $broken = OrderPayout::factory()->create(['status' => OrderPayoutStatus::Held, 'release_due_at' => now()->subDay(), 'net' => '13.00']);
    $real = app(App\Actions\Payments\MoolreGateway::class);
    app()->instance(App\Actions\Payments\MoolreGateway::class, new class($real, $broken->id) implements App\Actions\Payments\PaymentGateway
    {
        public function __construct(private App\Actions\Payments\MoolreGateway $real, private string $brokenId) {}

        public function startCheckout(App\Models\Payment $payment, string $returnUrl, string $customerEmail): string
        {
            return $this->real->startCheckout($payment, $returnUrl, $customerEmail);
        }

        public function checkPayment(App\Models\Payment $payment): App\Actions\Payments\PaymentUpdate
        {
            return $this->real->checkPayment($payment);
        }

        public function sendTransfer(OrderPayout $payout): App\Actions\Payments\TransferResult
        {
            throw_if($payout->id === $this->brokenId, new RuntimeException('boom'));

            return $this->real->sendTransfer($payout);
        }
    });
    $this->travel(4)->days();

    $this->artisan('payouts:release-due')->assertSuccessful();

    expect($this->order->payout->refresh()->status)->toBe(OrderPayoutStatus::Paid);
});
