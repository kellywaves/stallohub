<?php

declare(strict_types=1);

use App\Actions\CalculatePayoutBreakdown;
use App\Actions\CreateOrder;
use App\Actions\MarkOrderPaid;
use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Models\Business;
use App\Models\OrderPayout;
use App\Models\Product;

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
