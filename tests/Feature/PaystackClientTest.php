<?php

declare(strict_types=1);

use App\Actions\Paystack\DisableTestKeysInProduction;
use App\Enums\PaymentProvider;
use App\Exceptions\PaystackException;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    configurePaystack();
});

test('paystack is the active provider when chosen and its secret key is set', function (): void {
    expect(PaymentProvider::active())->toBe(PaymentProvider::Paystack)
        ->and(Business::onlinePaymentsEnabled())->toBeTrue();
});

test('paystack is not active without a secret key, so online payments are off', function (): void {
    config(['services.paystack.secret_key' => null]);

    expect(PaymentProvider::active())->toBeNull()
        ->and(Business::onlinePaymentsEnabled())->toBeFalse();
});

test('test keys are dropped in production, turning paystack off', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    config(['services.paystack.secret_key' => 'sk_test_abc']);

    app(DisableTestKeysInProduction::class)->handle();

    expect(PaymentProvider::Paystack->isEnabled())->toBeFalse();
});

test('starting a checkout sends the amount in pesewas and returns the paystack url', function (): void {
    Http::fake(['api.paystack.co/transaction/initialize' => Http::response([
        'status' => true, 'message' => 'Authorization URL created',
        'data' => ['authorization_url' => 'https://checkout.paystack.com/abc', 'reference' => 'SH-1'],
    ])]);
    $payment = Payment::factory()->for(Order::factory()->state(['total' => '300.00']))->create(['amount' => '300.00', 'provider' => PaymentProvider::Paystack]);

    $url = PaymentProvider::Paystack->gateway()->startCheckout($payment, 'https://shop.test/return', 'a@b.test');

    expect($url)->toBe('https://checkout.paystack.com/abc');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/transaction/initialize'
        && $request->hasHeader('Authorization', 'Bearer sk_live_secret')
        && $request['amount'] === 30000
        && $request['email'] === 'a@b.test'
        && $request['reference'] === $payment->reference
        && $request['currency'] === 'GHS'
        && $request['callback_url'] === 'https://shop.test/return');
});

test('a refused checkout throws with a plain message for the customer', function (): void {
    Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => false, 'message' => 'Invalid key'], 401)]);
    $payment = Payment::factory()->create(['provider' => PaymentProvider::Paystack]);

    try {
        PaymentProvider::Paystack->gateway()->startCheckout($payment, 'https://shop.test/return', 'a@b.test');
        $this->fail('Expected a PaystackException.');
    } catch (PaystackException $exception) {
        expect($exception->getMessage())->toBe('Invalid key')
            ->and($exception->customerMessage())->toBe('We could not start the payment. Please try again in a moment.');
    }
});

test('checking a payment verifies it with paystack', function (): void {
    Http::fake(['api.paystack.co/transaction/verify/*' => Http::response([
        'status' => true, 'message' => 'Verified',
        'data' => ['status' => 'success', 'amount' => 30000, 'id' => 99, 'reference' => 'SH-1'],
    ])]);
    $payment = Payment::factory()->create(['provider' => PaymentProvider::Paystack, 'reference' => 'SH-1']);

    $update = PaymentProvider::Paystack->gateway()->checkPayment($payment);

    expect($update->amount)->toBe('300.00')
        ->and($update->transactionId)->toBe('99');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/transaction/verify/SH-1');
});
