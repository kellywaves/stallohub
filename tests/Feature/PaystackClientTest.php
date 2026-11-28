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

test('paystack being unreachable is a provider error, not a crash', function (string $call): void {
    Http::fake(fn () => throw new Illuminate\Http\Client\ConnectionException('timed out'));
    $payment = Payment::factory()->create(['provider' => PaymentProvider::Paystack]);
    $gateway = PaymentProvider::Paystack->gateway();

    expect(fn () => $call === 'start' ? $gateway->startCheckout($payment, 'https://shop.test/r', 'a@b.test') : $gateway->checkPayment($payment))
        ->toThrow(PaystackException::class);
})->with(['start', 'check']);

test('an empty PAYMENT_PROVIDER does not switch off moolre installs that still use MOOLRE_ENABLED', function (): void {
    $_SERVER['PAYMENT_PROVIDER'] = $_ENV['PAYMENT_PROVIDER'] = '';
    $_SERVER['MOOLRE_ENABLED'] = $_ENV['MOOLRE_ENABLED'] = 'true';

    try {
        $services = require config_path('services.php');
    } finally {
        unset($_SERVER['MOOLRE_ENABLED'], $_ENV['MOOLRE_ENABLED']);
        $_SERVER['PAYMENT_PROVIDER'] = $_ENV['PAYMENT_PROVIDER'] = '';
    }

    expect($services['moolre']['enabled'])->toBeTrue()
        ->and($services['paystack']['enabled'])->toBeFalse();
});

test('PAYMENT_PROVIDER is read case-insensitively', function (): void {
    $_SERVER['PAYMENT_PROVIDER'] = $_ENV['PAYMENT_PROVIDER'] = ' Paystack ';

    try {
        $services = require config_path('services.php');
    } finally {
        $_SERVER['PAYMENT_PROVIDER'] = $_ENV['PAYMENT_PROVIDER'] = '';
    }

    expect($services['paystack']['enabled'])->toBeTrue();
});

test('an unknown PAYMENT_PROVIDER is logged loudly', function (): void {
    Illuminate\Support\Facades\Log::spy();
    config(['services.payments.provider' => 'stripe']);

    app(App\Actions\Payments\WarnAboutUnknownPaymentProvider::class)->handle();

    Illuminate\Support\Facades\Log::shouldHaveReceived('critical')->once();
});

test('a paystack answer that a payment does not exist is not retried', function (): void {
    Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => false, 'message' => 'Transaction reference not found'], 400)]);
    $payment = Payment::factory()->create(['provider' => PaymentProvider::Paystack]);

    try {
        PaymentProvider::Paystack->gateway()->checkPayment($payment);
    } catch (PaystackException) {
        //
    }

    Http::assertSentCount(1);
});

test('a paystack server error on a status check is retried', function (): void {
    Http::fake(['api.paystack.co/transaction/verify/*' => Http::sequence()
        ->push('', 502)
        ->push(['status' => true, 'data' => ['status' => 'success', 'amount' => 100, 'id' => 1]])]);
    $payment = Payment::factory()->create(['provider' => PaymentProvider::Paystack]);

    expect(PaymentProvider::Paystack->gateway()->checkPayment($payment)->status)->toBe(App\Enums\PaymentAttemptStatus::Success);
    Http::assertSentCount(2);
});
