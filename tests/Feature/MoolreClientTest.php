<?php

declare(strict_types=1);

use App\Actions\Moolre\ChargeMoolreMobileMoney;
use App\Actions\Moolre\CheckMoolrePayment;
use App\Actions\Moolre\CreateMoolrePaymentLink;
use App\Actions\Moolre\DisableSandboxInProduction;
use App\Enums\MobileMoneyNetwork;
use App\Exceptions\MoolreException;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    configureMoolre();
});

test('online payments are off when the switch is off', function (): void {
    config(['services.moolre.enabled' => false]);

    expect(Business::factory()->create()->acceptsOnlinePayments())->toBeFalse();
});

test('online payments are off when credentials are missing', function (): void {
    config(['services.moolre.public_key' => null]);

    expect(Business::factory()->create()->acceptsOnlinePayments())->toBeFalse()
        ->and(Business::moolreConfigured())->toBeFalse();
});

test('online payments are on with the switch and credentials and no payout details', function (): void {
    $business = Business::factory()->create(['payout_account_number' => null]);

    expect($business->acceptsOnlinePayments())->toBeTrue();
});

test('moolre stays configured for confirming payments when the switch is off', function (): void {
    config(['services.moolre.enabled' => false]);

    expect(Business::moolreConfigured())->toBeTrue()
        ->and(Business::onlinePaymentsEnabled())->toBeFalse();
});

test('the sandbox host is dropped in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    config(['services.moolre.base_url' => 'https://sandbox.moolre.com']);

    app(DisableSandboxInProduction::class)->handle();

    expect(config('services.moolre.enabled'))->toBeFalse();
});

test('the live host stays enabled in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    app(DisableSandboxInProduction::class)->handle();

    expect(config('services.moolre.enabled'))->toBeTrue();
});

test('moolre client sends auth headers to the base url', function (): void {
    Http::fake();

    Http::moolre()->post('/open/transact/status', []);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.moolre.com/open/transact/status'
        && $request->hasHeader('X-API-USER', 'stallohub')
        && $request->hasHeader('X-API-PUBKEY', 'pub-key'));
});

test('a payment link is created for the payment and its checkout url returned', function (): void {
    Http::fake(['api.moolre.com/embed/link' => Http::response([
        'status' => 1, 'code' => 'POS09', 'message' => 'Created',
        'data' => ['reference' => 'ML-1', 'authorization_url' => 'https://pos.moolre.com/pay/abc'],
    ])]);
    $payment = Payment::factory()->for(Order::factory()->state(['total' => '120.00']))->create(['amount' => '120.00']);

    $url = app(CreateMoolrePaymentLink::class)->handle($payment, 'https://shop.test/return', 'https://shop.test/webhooks/moolre', 'a@b.test');

    expect($url)->toBe('https://pos.moolre.com/pay/abc');
    Http::assertSent(fn (Request $request): bool => $request['amount'] === '120.00'
        && $request['externalref'] === $payment->reference
        && $request['accountnumber'] === '1000000000001'
        && $request['currency'] === 'GHS'
        && $request['reusable'] === '0'
        && $request['redirect'] === 'https://shop.test/return'
        && $request['callback'] === 'https://shop.test/webhooks/moolre');
});

test('a payment link without a checkout url throws', function (): void {
    Http::fake(['api.moolre.com/embed/link' => Http::response(['status' => 0, 'code' => 'INP02', 'message' => 'Duplicate reference'])]);
    $payment = Payment::factory()->create();

    app(CreateMoolrePaymentLink::class)->handle($payment, 'https://shop.test/r', 'https://shop.test/w', 'a@b.test');
})->throws(MoolreException::class, 'Duplicate reference');

test('a mobile money prompt is sent on the moolre channel with an idempotency key', function (): void {
    Http::fake(['api.moolre.com/open/transact/payment' => Http::response(['status' => 1, 'code' => 'TR099', 'message' => 'Prompt sent'])]);
    $payment = Payment::factory()->create(['amount' => '25.00']);

    $code = app(ChargeMoolreMobileMoney::class)->handle($payment, '0201234567', MobileMoneyNetwork::Telecel);

    expect($code)->toBe('TR099');
    Http::assertSent(fn (Request $request): bool => $request['channel'] === 'TELECEL'
        && $request['payer'] === '0201234567'
        && $request['amount'] === '25.00'
        && $request['externalref'] === $payment->reference
        && $request->hasHeader('Idempotency-Key', $payment->reference));
});

test('a pending answer to a prompt is returned, not thrown', function (): void {
    Http::fake(['api.moolre.com/open/transact/payment' => Http::response(['status' => 0, 'code' => 'TP18', 'message' => 'Timeout'])]);

    expect(app(ChargeMoolreMobileMoney::class)->handle(Payment::factory()->create(), '0241234567', MobileMoneyNetwork::Mtn))->toBe('TP18');
});

test('a prompt for a number that needs an otp throws with the moolre code', function (): void {
    Http::fake(['api.moolre.com/open/transact/payment' => Http::response(['status' => 0, 'code' => 'TP14', 'message' => 'Verify phone'])]);

    try {
        app(ChargeMoolreMobileMoney::class)->handle(Payment::factory()->create(), '0241234567', MobileMoneyNetwork::Mtn);
        $this->fail('Expected a MoolreException.');
    } catch (MoolreException $exception) {
        expect($exception->moolreCode)->toBe('TP14');
    }
});

test('the payment status is read by external reference', function (): void {
    Http::fake(['api.moolre.com/open/transact/status' => Http::response([
        'status' => 1, 'code' => 'SS01', 'message' => 'Transaction Successful',
        'data' => ['txstatus' => 1, 'amount' => '120.00', 'transactionid' => '31772290', 'externalref' => 'SH-1'],
    ])]);

    $status = app(CheckMoolrePayment::class)->handle('SH-1');

    expect($status['txstatus'])->toBe(1)
        ->and($status['amount'])->toBe('120.00')
        ->and($status['transactionid'])->toBe('31772290');
    Http::assertSent(fn (Request $request): bool => $request['idtype'] === '1' && $request['id'] === 'SH-1' && $request['type'] === 1);
});

test('a failed status lookup throws', function (): void {
    Http::fake(['api.moolre.com/open/transact/status' => Http::response(['status' => 0, 'code' => 'TS04', 'message' => 'Not found'])]);

    app(CheckMoolrePayment::class)->handle('SH-1');
})->throws(MoolreException::class);

test('each network maps to its moolre channel code', function (): void {
    expect(MobileMoneyNetwork::Mtn->moolreChannel())->toBe('MTN')
        ->and(MobileMoneyNetwork::Telecel->moolreChannel())->toBe('TELECEL')
        ->and(MobileMoneyNetwork::AirtelTigo->moolreChannel())->toBe('AT');
});

test('sandbox prompts skip the one-time code and live prompts never send the flag', function (string $baseUrl, bool $skips): void {
    configureMoolre(['base_url' => $baseUrl]);
    Http::fake(['*/open/transact/payment' => Http::response(['status' => 1, 'code' => 'TR099'])]);

    app(ChargeMoolreMobileMoney::class)->handle(Payment::factory()->create(), '0240000111', MobileMoneyNetwork::Mtn);

    Http::assertSent(fn (Request $request): bool => ($request['skipotp'] ?? null) === ($skips ? true : null));
})->with([
    'sandbox' => ['https://sandbox.moolre.com', true],
    'live' => ['https://api.moolre.com', false],
]);
