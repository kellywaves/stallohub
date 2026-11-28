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

test('a moolre transfer sends only the private key, as moolre rejects transfers that also carry the public key', function (): void {
    Http::fake(['api.moolre.com/open/transact/transfer' => Http::response([
        'status' => '1', 'code' => 'OBGH01', 'message' => ['Pay out Successful'],
        'data' => ['txstatus' => 1, 'transactionid' => '32759150'],
    ])]);

    PaymentProvider::Moolre->gateway()->sendTransfer(heldPayout($this->business, PaymentProvider::Moolre));

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.moolre.com/open/transact/transfer'
        && ! $request->hasHeader('X-API-PUBKEY'));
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

function releasingPayout(Business $business, PaymentProvider $provider): OrderPayout
{
    $payout = heldPayout($business, $provider);
    $payout->update(['status' => App\Enums\OrderPayoutStatus::Releasing]);

    return $payout;
}

/**
 * @return array<string, mixed>
 */
function paystackTransferEvent(OrderPayout $payout, string $event, int $id = 501): array
{
    return ['event' => $event, 'data' => ['id' => $id, 'reference' => $payout->transfer_reference, 'transfer_code' => 'TRF_9', 'status' => str_replace('transfer.', '', $event), 'amount' => 27950, 'reason' => 'x', 'recipient' => ['details' => ['account_number' => '0241234567']]]];
}

test('a signed paystack transfer.success marks the payout paid and is applied once', function (): void {
    Illuminate\Support\Facades\Notification::fake();
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);

    sendPaystackWebhook(paystackTransferEvent($payout, 'transfer.success'))->assertOk();
    sendPaystackWebhook(paystackTransferEvent($payout, 'transfer.success'))->assertOk();

    expect($payout->refresh())
        ->status->toBe(App\Enums\OrderPayoutStatus::Paid)
        ->provider_transfer_id->toBe('TRF_9')
        ->paid_at->not->toBeNull();
    Illuminate\Support\Facades\Notification::assertSentTimes(App\Notifications\OrderPayoutPaid::class, 0);
    expect(App\Models\PaymentTransaction::query()->where('event', 'transfer.success')->count())->toBe(1)
        ->and(json_encode(App\Models\PaymentTransaction::query()->where('event', 'transfer.success')->sole()->payload))->not->toContain('0241234567');
});

test('a paystack transfer.failed marks a sending payout failed', function (): void {
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);

    sendPaystackWebhook(paystackTransferEvent($payout, 'transfer.failed'))->assertOk();

    expect($payout->refresh()->status)->toBe(App\Enums\OrderPayoutStatus::Failed);
});

test('a reversed transfer after success puts the payout back for an admin', function (): void {
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);

    sendPaystackWebhook(paystackTransferEvent($payout, 'transfer.success'))->assertOk();
    sendPaystackWebhook(paystackTransferEvent($payout, 'transfer.reversed', 502))->assertOk();

    expect($payout->refresh())
        ->status->toBe(App\Enums\OrderPayoutStatus::Failed)
        ->failure_reason->toBe('reversed');
});

test('a webhook that lands before the transfer call returns still leaves the payout paid', function (): void {
    $payout = heldPayout($this->business, PaymentProvider::Paystack);
    $this->business->forceFill(['paystack_recipient_code' => 'RCP_first', 'paystack_recipient_for' => app(App\Actions\Payments\ResolvePayoutDestination::class)->fingerprint($this->business)])->save();
    Http::fake(['api.paystack.co/transfer' => function () use ($payout) {
        // Paystack's webhook for this transfer arrives while the API call is still open.
        sendPaystackWebhook(paystackTransferEvent($payout->refresh(), 'transfer.success'));

        return Http::response(['status' => true, 'message' => 'Queued', 'data' => ['status' => 'pending', 'transfer_code' => 'TRF_9']]);
    }]);

    app(App\Actions\ReleaseOrderPayout::class)->handle($payout);

    expect($payout->refresh()->status)->toBe(App\Enums\OrderPayoutStatus::Paid);
});

test('a moolre payout.succeeded marks the payout paid', function (): void {
    $payout = releasingPayout($this->business, PaymentProvider::Moolre);

    sendMoolreWebhook([
        'status' => 1, 'code' => 'OBGH01', 'message' => 'Payout', 'event' => 'payout.succeeded', 'event_id' => 'evt_payout_1',
        'data' => ['txstatus' => 1, 'externalref' => $payout->transfer_reference, 'transactionid' => '32759150', 'receiver' => '0241234567'],
    ])->assertOk();

    expect($payout->refresh())
        ->status->toBe(App\Enums\OrderPayoutStatus::Paid)
        ->provider_transfer_id->toBe('32759150');
});

test('a webhook for an earlier attempt changes nothing', function (): void {
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);
    $old = $payout->transfer_reference;
    $payout->update(['transfer_reference' => 'po_newer_attempt_2']);

    sendPaystackWebhook(['event' => 'transfer.success', 'data' => ['id' => 9, 'reference' => $old, 'transfer_code' => 'TRF_old']])->assertOk();

    expect($payout->refresh()->status)->toBe(App\Enums\OrderPayoutStatus::Releasing);
});

test('a paystack server error or timeout leaves the transfer pending, never failed', function (int $status): void {
    $this->business->forceFill(['paystack_recipient_code' => 'RCP_first', 'paystack_recipient_for' => app(App\Actions\Payments\ResolvePayoutDestination::class)->fingerprint($this->business)])->save();
    Http::fake(['api.paystack.co/transfer' => Http::response('<html>Bad gateway</html>', $status)]);

    expect(PaymentProvider::Paystack->gateway()->sendTransfer(heldPayout($this->business, PaymentProvider::Paystack))->status)
        ->toBe(PaymentAttemptStatus::Pending);
})->with([502, 500, 504]);

test('a moolre server error leaves the transfer pending, never failed', function (): void {
    Http::fake(['api.moolre.com/open/transact/transfer' => Http::response('', 503)]);

    expect(PaymentProvider::Moolre->gateway()->sendTransfer(heldPayout($this->business, PaymentProvider::Moolre))->status)
        ->toBe(PaymentAttemptStatus::Pending);
});

test('a late success for an earlier attempt still marks the payout paid', function (): void {
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);
    $first = $payout->transfer_reference;
    $payout->update(['transfer_reference' => 'po_second_attempt_2', 'previous_transfer_references' => [$first]]);

    sendPaystackWebhook(['event' => 'transfer.success', 'data' => ['id' => 70, 'reference' => $first, 'transfer_code' => 'TRF_first']])->assertOk();

    expect($payout->refresh()->status)->toBe(App\Enums\OrderPayoutStatus::Paid);
});

test('a success for an earlier attempt on an already paid payout is flagged as paid twice', function (): void {
    Illuminate\Support\Facades\Log::spy();
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);
    $first = $payout->transfer_reference;
    $payout->update(['status' => App\Enums\OrderPayoutStatus::Paid, 'paid_at' => now(), 'transfer_reference' => 'po_second_attempt_2', 'previous_transfer_references' => [$first]]);

    sendPaystackWebhook(['event' => 'transfer.success', 'data' => ['id' => 71, 'reference' => $first, 'transfer_code' => 'TRF_first']])->assertOk();

    expect($payout->refresh()->failure_reason)->toBe('paid_twice');
    Illuminate\Support\Facades\Log::shouldHaveReceived('critical')->once();
});

test('a success delivered after a reversal of the same transfer does not mark it paid', function (): void {
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);

    sendPaystackWebhook(paystackTransferEvent($payout, 'transfer.reversed', 601))->assertOk();
    sendPaystackWebhook(paystackTransferEvent($payout, 'transfer.success', 602))->assertOk();

    expect($payout->refresh())
        ->status->toBe(App\Enums\OrderPayoutStatus::Failed)
        ->failure_reason->toBe('reversed');
});

test('a recipient saved for old payout details is never reused for new ones', function (): void {
    $stale = Business::query()->findOrFail($this->business->id);
    $calls = 0;
    Http::fake([
        'api.paystack.co/transferrecipient' => function () use (&$calls) {
            if (++$calls === 1) {
                // The vendor saves new details while the first recipient is being created.
                app(SaveBusinessPayout::class)->handle(Business::query()->findOrFail($this->business->id), PayoutMethod::MobileMoney, MobileMoneyNetwork::Telecel->label(), '0201234567', 'Kofi Mensah');

                return Http::response(['status' => true, 'data' => ['recipient_code' => 'RCP_old']]);
            }

            return Http::response(['status' => true, 'data' => ['recipient_code' => 'RCP_new']]);
        },
        'api.paystack.co/transfer' => Http::response(['status' => true, 'data' => ['status' => 'success', 'transfer_code' => 'TRF_1']]),
    ]);

    $payment = Payment::factory()->for(Order::factory()->for($stale))->create(['provider' => PaymentProvider::Paystack]);
    $first = OrderPayout::factory()->for($payment)->create(['provider' => PaymentProvider::Paystack, 'net' => '10.00', 'transfer_reference' => 'po_a_1']);
    $first->setRelation('business', $stale);
    PaymentProvider::Paystack->gateway()->sendTransfer($first);

    PaymentProvider::Paystack->gateway()->sendTransfer(heldPayout($this->business->refresh(), PaymentProvider::Paystack));

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.paystack.co/transfer' && $request['recipient'] === 'RCP_new');
});

test('an earlier attempt and the retry both succeeding is flagged as paid twice', function (): void {
    Illuminate\Support\Facades\Log::spy();
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);
    $first = $payout->transfer_reference;
    $payout->update(['transfer_reference' => 'po_second_attempt_2', 'previous_transfer_references' => [$first]]);

    sendPaystackWebhook(['event' => 'transfer.success', 'data' => ['id' => 80, 'reference' => $first, 'transfer_code' => 'TRF_first']])->assertOk();
    sendPaystackWebhook(['event' => 'transfer.success', 'data' => ['id' => 81, 'reference' => 'po_second_attempt_2', 'transfer_code' => 'TRF_second']])->assertOk();

    expect($payout->refresh())
        ->status->toBe(App\Enums\OrderPayoutStatus::Paid)
        ->failure_reason->toBe('paid_twice');
    Illuminate\Support\Facades\Log::shouldHaveReceived('critical')->once();
});

test('a reversal of the earlier attempt that paid puts the payout back for an admin', function (): void {
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);
    $first = $payout->transfer_reference;
    $payout->update(['transfer_reference' => 'po_second_attempt_2', 'previous_transfer_references' => [$first]]);

    sendPaystackWebhook(['event' => 'transfer.success', 'data' => ['id' => 90, 'reference' => $first, 'transfer_code' => 'TRF_first']])->assertOk();
    sendPaystackWebhook(['event' => 'transfer.reversed', 'data' => ['id' => 91, 'reference' => $first, 'transfer_code' => 'TRF_first']])->assertOk();

    expect($payout->refresh())
        ->status->toBe(App\Enums\OrderPayoutStatus::Failed)
        ->failure_reason->toBe('reversed');
});

test('a late transfer success after the customer was refunded is flagged, never marked paid', function (): void {
    Illuminate\Support\Facades\Log::spy();
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);
    $first = $payout->transfer_reference;
    $payout->update(['status' => App\Enums\OrderPayoutStatus::Refunded, 'resolution' => 'refunded']);

    sendPaystackWebhook(['event' => 'transfer.success', 'data' => ['id' => 95, 'reference' => $first, 'transfer_code' => 'TRF_x']])->assertOk();

    expect($payout->refresh())
        ->status->toBe(App\Enums\OrderPayoutStatus::Refunded)
        ->failure_reason->toBe('paid_after_refund');
    Illuminate\Support\Facades\Log::shouldHaveReceived('critical')->once();
});

test('a stale success for an earlier attempt that was reversed does not mark the retry paid', function (): void {
    $payout = releasingPayout($this->business, PaymentProvider::Paystack);
    $first = $payout->transfer_reference;

    sendPaystackWebhook(['event' => 'transfer.reversed', 'data' => ['id' => 120, 'reference' => $first, 'transfer_code' => 'TRF_first']])->assertOk();
    $payout->refresh()->update(['status' => App\Enums\OrderPayoutStatus::Releasing, 'failure_reason' => null, 'transfer_reference' => 'po_retry_2', 'previous_transfer_references' => [$first]]);
    sendPaystackWebhook(['event' => 'transfer.success', 'data' => ['id' => 121, 'reference' => $first, 'transfer_code' => 'TRF_first']])->assertOk();

    expect($payout->refresh()->status)->toBe(App\Enums\OrderPayoutStatus::Releasing);
});
