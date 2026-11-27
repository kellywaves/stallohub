<?php

declare(strict_types=1);

use App\Actions\Paystack\RefundPaystackPayment;
use App\Actions\SaveBusinessPayout;
use App\Enums\MobileMoneyNetwork;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;
use App\Enums\PayoutMethod;
use App\Models\Business;
use App\Models\Order;
use App\Models\OrderPayout;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

beforeEach(function (): void {
    configureMoolre(['private_key' => 'moolre-private']);
    config(['services.paystack.secret_key' => 'sk_live_secret', 'services.paystack.base_url' => 'https://api.paystack.co']);

    $this->business = Business::factory()->create([
        'name' => 'Kofi Threads',
        'payout_method' => PayoutMethod::MobileMoney,
        'payout_bank_name' => MobileMoneyNetwork::Mtn->label(),
        'payout_account_number' => '0241234567',
        'payout_account_name' => 'Kofi Mensah',
    ]);
});

function heldPayout(Business $business, PaymentProvider $provider, string $net = '279.50'): OrderPayout
{
    $payment = Payment::factory()->for(Order::factory()->for($business))->create(['provider' => $provider]);

    return OrderPayout::factory()->for($payment)->create([
        'provider' => $provider,
        'net' => $net,
        'attempts' => 1,
        'transfer_reference' => 'po_'.Str::lower(Str::random(20)).'_1',
    ]);
}

function fakePaystackTransfers(string $status = 'success'): void
{
    Http::fake([
        'api.paystack.co/transferrecipient' => Http::sequence()
            ->push(['status' => true, 'message' => 'Created', 'data' => ['recipient_code' => 'RCP_first']])
            ->push(['status' => true, 'message' => 'Created', 'data' => ['recipient_code' => 'RCP_second']]),
        'api.paystack.co/transfer' => Http::response(['status' => true, 'message' => 'Queued', 'data' => ['status' => $status, 'transfer_code' => 'TRF_1', 'reference' => 'x']]),
    ]);
}

test('moolre sends the net to the business mobile money number with the private key', function (): void {
    Http::fake(['api.moolre.com/open/transact/transfer' => Http::response([
        'status' => '1', 'code' => 'OBGH01', 'message' => ['Pay out Successful'],
        'data' => ['txstatus' => 1, 'transactionid' => '32759150'],
    ])]);
    $payout = heldPayout($this->business, PaymentProvider::Moolre);

    $result = PaymentProvider::Moolre->gateway()->sendTransfer($payout);

    expect($result->status)->toBe(PaymentAttemptStatus::Success)
        ->and($result->providerTransferId)->toBe('32759150');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.moolre.com/open/transact/transfer'
        && $request->hasHeader('X-API-KEY', 'moolre-private')
        && $request->hasHeader('X-API-USER', 'stallohub')
        && $request->hasHeader('Idempotency-Key', $payout->transfer_reference)
        && $request['type'] === 1
        && $request['channel'] === 'MTN'
        && $request['amount'] === '279.50'
        && $request['currency'] === 'GHS'
        && $request['receiver'] === '0241234567'
        && $request['externalref'] === $payout->transfer_reference
        && $request['accountnumber'] === '1000000000001');
});

test('a moolre transfer that is pending or unreachable is pending, not failed', function (string $answer): void {
    $answer === 'unreachable'
        ? Http::fake(fn () => throw new ConnectionException('timed out'))
        : Http::fake(['*' => Http::response(['status' => '1', 'code' => 'TR01', 'message' => ['Processing'], 'data' => ['txstatus' => 0]])]);
    $payout = heldPayout($this->business, PaymentProvider::Moolre);

    expect(PaymentProvider::Moolre->gateway()->sendTransfer($payout)->status)->toBe(PaymentAttemptStatus::Pending);
})->with(['accepted, not final', 'unreachable']);

test('a moolre transfer it refuses is failed', function (): void {
    Http::fake(['*' => Http::response(['status' => '0', 'code' => 'PY05', 'message' => ['Failed'], 'data' => ['txstatus' => 2]])]);
    $payout = heldPayout($this->business, PaymentProvider::Moolre);

    expect(PaymentProvider::Moolre->gateway()->sendTransfer($payout)->status)->toBe(PaymentAttemptStatus::Failed);
});

test('paystack creates the recipient once and reuses it', function (): void {
    fakePaystackTransfers();

    $first = PaymentProvider::Paystack->gateway()->sendTransfer(heldPayout($this->business, PaymentProvider::Paystack));
    PaymentProvider::Paystack->gateway()->sendTransfer(heldPayout($this->business->refresh(), PaymentProvider::Paystack));

    expect($first->status)->toBe(PaymentAttemptStatus::Success)
        ->and($first->providerTransferId)->toBe('TRF_1')
        ->and($this->business->refresh()->paystack_recipient_code)->toBe('RCP_first');
    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/transferrecipient'
        && $request['type'] === 'mobile_money'
        && $request['bank_code'] === 'MTN'
        && $request['account_number'] === '0241234567'
        && $request['name'] === 'Kofi Mensah'
        && $request['currency'] === 'GHS');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/transfer'
        && $request['source'] === 'balance'
        && $request['amount'] === 27950
        && $request['recipient'] === 'RCP_first');
});

test('changing payout details makes the next paystack transfer create a new recipient', function (): void {
    fakePaystackTransfers();
    PaymentProvider::Paystack->gateway()->sendTransfer(heldPayout($this->business, PaymentProvider::Paystack));

    app(SaveBusinessPayout::class)->handle($this->business->refresh(), PayoutMethod::MobileMoney, MobileMoneyNetwork::Telecel->label(), '0201234567', 'Kofi Mensah');
    PaymentProvider::Paystack->gateway()->sendTransfer(heldPayout($this->business->refresh(), PaymentProvider::Paystack));

    expect($this->business->refresh()->paystack_recipient_code)->toBe('RCP_second');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/transferrecipient'
        && $request['account_number'] === '0201234567'
        && $request['bank_code'] === 'VOD');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/transfer' && $request['recipient'] === 'RCP_second');
});

test('paystack transfers waiting on otp are pending', function (): void {
    fakePaystackTransfers('otp');

    expect(PaymentProvider::Paystack->gateway()->sendTransfer(heldPayout($this->business, PaymentProvider::Paystack))->status)
        ->toBe(PaymentAttemptStatus::Pending);
});

test('bank accounts and missing details are not transferred', function (array $details, string $reason): void {
    Http::fake();
    $this->business->forceFill($details)->save();

    foreach (PaymentProvider::cases() as $provider) {
        $result = $provider->gateway()->sendTransfer(heldPayout($this->business->refresh(), $provider));

        expect($result->status)->toBe(PaymentAttemptStatus::Failed)
            ->and($result->message)->toBe($reason);
    }

    Http::assertNothingSent();
})->with([
    'bank account' => [['payout_method' => PayoutMethod::Bank, 'payout_bank_name' => 'GCB Bank'], 'bank_manual'],
    'no details' => [['payout_method' => null, 'payout_account_number' => null], 'no_payout_details'],
]);

test('paystack refunds a payment by its reference', function (): void {
    Http::fake(['api.paystack.co/refund' => Http::response(['status' => true, 'message' => 'Refund queued', 'data' => ['id' => 3018284]])]);
    $payment = Payment::factory()->create(['provider' => PaymentProvider::Paystack, 'reference' => 'SH-9-ABC']);

    expect(app(RefundPaystackPayment::class)->handle($payment))->toBe('3018284');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/refund' && $request['transaction'] === 'SH-9-ABC');
});
