<?php

declare(strict_types=1);

use App\Actions\AdvanceFulfillment;
use App\Actions\CalculatePayoutBreakdown;
use App\Actions\CreateOrder;
use App\Actions\MarkOrderPaid;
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
