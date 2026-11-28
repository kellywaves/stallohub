<?php

declare(strict_types=1);

use App\Actions\AddSmsCredits;
use App\Actions\StartBroadcast;
use App\Enums\BroadcastStatus;
use App\Enums\DeliveryStatus;
use App\Enums\SenderIdStatus;
use App\Enums\SmsCreditReason;
use App\Models\Broadcast;
use App\Models\Business;
use App\Models\Customer;
use App\Models\SenderIdApplication;
use App\Models\SmsCreditTransaction;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config(['services.sms.driver' => 'arkesel', 'services.arkesel.key' => 'test-key', 'services.arkesel.sender_id' => 'StalloHub']);

    $this->business = Business::factory()->create(['name' => 'Kofi Kicks', 'phone' => null]);
    Customer::factory()->for($this->business)->create(['name' => 'Ama Owusu', 'phone' => '+233241111111']);
    Customer::factory()->for($this->business)->create(['name' => 'Kwame Asante', 'phone' => '+233241111112']);
});

function giveCredits(Business $business, int $credits): void
{
    app(AddSmsCredits::class)->handle($business, $credits, SmsCreditReason::Adjustment);
}

function customerBroadcast(Business $business, string $body = 'Sale today, {first_name}'): Broadcast
{
    return Broadcast::factory()->for($business)->create(['body' => $body, 'audience' => ['type' => 'customers']]);
}

test('a vendor broadcast charges a credit per segment and texts each customer under the approved sender id', function (): void {
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
    giveCredits($this->business, 10);
    SenderIdApplication::factory()->for($this->business)->create(['sender_id' => 'KofiKicks', 'status' => SenderIdStatus::Approved]);
    $broadcast = customerBroadcast($this->business);

    app(StartBroadcast::class)->handle($broadcast);

    $broadcast->refresh();

    expect($broadcast->status)->toBe(BroadcastStatus::Sent)
        ->and($broadcast->sender_id)->toBe('KofiKicks')
        ->and($broadcast->credits_charged)->toBe(2)
        ->and($broadcast->recipients_count)->toBe(2)
        ->and($broadcast->sent_count)->toBe(2)
        ->and($this->business->refresh()->sms_credits)->toBe(8);

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request['sender'] === 'KofiKicks' && $request['message'] === 'Sale today, Ama' && $request['recipients'] === ['233241111111']);
});

test('without an approved sender id the text starts with the business name and goes out as StalloHub', function (): void {
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
    giveCredits($this->business, 10);

    app(StartBroadcast::class)->handle(customerBroadcast($this->business, 'Sale today'));

    Http::assertSent(fn (Request $request): bool => $request['sender'] === 'StalloHub' && $request['message'] === 'Kofi Kicks: Sale today');
});

test('a ucs-2 character doubles the cost of a 100-character text', function (): void {
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
    giveCredits($this->business, 10);
    SenderIdApplication::factory()->for($this->business)->create(['sender_id' => 'KofiKicks', 'status' => SenderIdStatus::Approved]);

    $broadcast = customerBroadcast($this->business, 'Pay ₵5 '.str_repeat('a', 93));
    app(StartBroadcast::class)->handle($broadcast);

    expect($broadcast->refresh()->credits_charged)->toBe(4);
});

test('a vendor broadcast without enough credits fails and texts nobody', function (): void {
    Http::fake();
    giveCredits($this->business, 1);
    $broadcast = customerBroadcast($this->business);

    app(StartBroadcast::class)->handle($broadcast);

    $broadcast->refresh();

    expect($broadcast->status)->toBe(BroadcastStatus::Failed)
        ->and($broadcast->failure_reason)->toBe('insufficient_credits')
        ->and($broadcast->recipients()->exists())->toBeFalse()
        ->and($this->business->refresh()->sms_credits)->toBe(1);

    Http::assertNothingSent();
});

test('failed texts are refunded when the broadcast finishes', function (): void {
    Http::fake([
        'sms.arkesel.com/*' => Http::sequence()
            ->push(['status' => 'success'])
            ->push(['message' => 'Invalid number'], 422),
    ]);
    giveCredits($this->business, 10);
    $broadcast = customerBroadcast($this->business);

    app(StartBroadcast::class)->handle($broadcast);

    $broadcast->refresh();
    $failed = $broadcast->recipients()->where('status', DeliveryStatus::Failed)->sole();

    expect($broadcast->status)->toBe(BroadcastStatus::Sent)
        ->and($broadcast->sent_count)->toBe(1)
        ->and($broadcast->failed_count)->toBe(1)
        ->and($failed->error)->toContain('Invalid number')
        ->and($this->business->refresh()->sms_credits)->toBe(9)
        ->and(SmsCreditTransaction::query()->where('reason', SmsCreditReason::BroadcastRefund)->sole()->credits)->toBe(1);
});

test('starting a broadcast twice charges and freezes recipients once', function (): void {
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
    giveCredits($this->business, 10);
    $broadcast = customerBroadcast($this->business);

    app(StartBroadcast::class)->handle($broadcast);
    app(StartBroadcast::class)->handle(Broadcast::query()->findOrFail($broadcast->id));

    expect(SmsCreditTransaction::query()->where('reason', SmsCreditReason::BroadcastSpend)->count())->toBe(1)
        ->and($broadcast->refresh()->recipients_count)->toBe(2);

    Http::assertSentCount(2);
});

test('a customer who opts out before the broadcast starts is not texted', function (): void {
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
    giveCredits($this->business, 10);
    $broadcast = customerBroadcast($this->business);

    Customer::query()->where('phone', '+233241111112')->update(['sms_opted_out_at' => now()]);
    app(StartBroadcast::class)->handle($broadcast);

    Http::assertSentCount(1);
    expect($broadcast->refresh()->credits_charged)->toBe(1);
});

test('a platform broadcast texts businesses and costs no credits', function (): void {
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
    Business::factory()->count(2)->sequence(['phone' => '+233201111111'], ['phone' => '+233201111112'])->create();
    $broadcast = Broadcast::factory()->create(['business_id' => null, 'body' => 'Fees change next month', 'audience' => ['type' => 'businesses']]);

    app(StartBroadcast::class)->handle($broadcast);

    expect($broadcast->refresh()->status)->toBe(BroadcastStatus::Sent)
        ->and($broadcast->credits_charged)->toBe(0)
        ->and(SmsCreditTransaction::query()->exists())->toBeFalse();

    Http::assertSent(fn (Request $request): bool => $request['sender'] === 'StalloHub' && $request['message'] === 'Fees change next month');
});

test('a text keeps waiting through rate limits for half a day instead of running out of tries', function (): void {
    $job = new App\Jobs\DeliverBroadcastSms('any-recipient');

    expect($job->retryUntil()->greaterThanOrEqualTo(now()->addHours(12)))->toBeTrue()
        ->and($job->tries ?? null)->toBeNull();
});

test('a broadcast that throws before charging goes back to scheduled so it can start again', function (): void {
    Http::fake();
    giveCredits($this->business, 10);
    $broadcast = Broadcast::factory()->for($this->business)->create(['audience' => []]);

    expect(fn () => app(StartBroadcast::class)->handle($broadcast))->toThrow(ErrorException::class);

    expect($broadcast->refresh()->status)->toBe(BroadcastStatus::Scheduled)
        ->and($this->business->refresh()->sms_credits)->toBe(10);
});

test('a broadcast whose texts cannot be queued fails and gives the credits back', function (): void {
    giveCredits($this->business, 10);
    $broadcast = customerBroadcast($this->business);
    Illuminate\Support\Facades\Bus::shouldReceive('batch')->andThrow(new RuntimeException('Queue is down'));

    app(StartBroadcast::class)->handle($broadcast);

    expect($broadcast->refresh()->status)->toBe(BroadcastStatus::Failed)
        ->and($broadcast->failure_reason)->toBe(Broadcast::QUEUE_FAILED)
        ->and($this->business->refresh()->sms_credits)->toBe(10);
});
