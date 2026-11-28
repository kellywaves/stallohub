<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/
use App\Enums\PaymentAttemptStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        Str::createRandomStringsNormally();
        Str::createUuidsNormally();
        Http::preventStrayRequests();
        Sleep::fake();

        $this->freezeTime();
    })
    ->in('Browser', 'Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', fn () => $this->toBe(1));

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Switch online payments on with test Moolre credentials.
 *
 * @param  array<string, mixed>  $overrides  Keys under services.moolre, e.g. ['enabled' => false].
 */
function configureMoolre(array $overrides = []): void
{
    $settings = [
        'enabled' => true,
        'base_url' => 'https://api.moolre.com',
        'user' => 'stallohub',
        'public_key' => 'pub-key',
        'webhook_secret' => 'whsec',
        'account_number' => '1000000000001',
        'customer_email_domain' => 'customers.test',
        ...$overrides,
    ];

    config(['services.paystack.enabled' => false]);
    config(collect($settings)->mapWithKeys(fn (mixed $value, string $key): array => ["services.moolre.{$key}" => $value])->all());
}

/**
 * Make Paystack the active provider with test credentials (Moolre is switched off, as only one
 * provider is active at a time).
 *
 * @param  array<string, mixed>  $overrides  Keys under services.paystack, e.g. ['secret_key' => null].
 */
function configurePaystack(array $overrides = []): void
{
    $settings = [
        'enabled' => true,
        'base_url' => 'https://api.paystack.co',
        'secret_key' => 'sk_live_secret',
        'public_key' => 'pk_live_public',
        ...$overrides,
    ];

    config(['services.moolre.enabled' => false]);
    config(collect($settings)->mapWithKeys(fn (mixed $value, string $key): array => ["services.paystack.{$key}" => $value])->all());
}

function fakeMoolreLink(): void
{
    Http::fake([
        'api.moolre.com/embed/link' => Http::response([
            'status' => 1, 'code' => 'POS09', 'message' => 'Created',
            'data' => ['reference' => 'ML-1', 'authorization_url' => 'https://pos.moolre.com/pay/abc123'],
        ]),
    ]);
}

function startMoolreCheckout(Order $order): Payment
{
    fakeMoolreLink();

    test()->post(route('public-orders.payments.store', $order->public_token))
        ->assertRedirect('https://pos.moolre.com/pay/abc123');

    return $order->payments()->where('status', PaymentAttemptStatus::Pending)->sole();
}

/**
 * @return array<string, mixed>
 */
function moolreCallback(Payment $payment, array $data = [], string $event = 'payment.succeeded', string $eventId = 'evt_1'): array
{
    return [
        'status' => 1,
        'code' => $event === 'payment.succeeded' ? 'P01' : 'P02',
        'message' => 'Payment',
        'data' => [
            'txstatus' => $event === 'payment.succeeded' ? 1 : 2,
            'payer' => '233241234567',
            'accountnumber' => '1000000000001',
            'amount' => '300.00',
            'value' => '297.00',
            'transactionid' => '31772290',
            'externalref' => $payment->reference,
            'ts' => '2026-11-25 10:00:00',
            ...$data,
        ],
        'event_id' => $eventId,
        'event' => $event,
        'created' => '2026-11-25T10:00:00Z',
    ];
}

function sendMoolreWebhook(array $body, ?string $secret = 'whsec', ?int $timestamp = null): Illuminate\Testing\TestResponse
{
    $raw = json_encode($body, JSON_THROW_ON_ERROR);
    $timestamp ??= now()->getTimestamp();

    $headers = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_MOOLRE_EVENT_ID' => (string) ($body['event_id'] ?? ''),
        'HTTP_X_MOOLRE_EVENT' => (string) ($body['event'] ?? ''),
    ];

    if ($secret !== null) {
        $headers['HTTP_X_MOOLRE_SIGNATURE'] = 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$raw, $secret);
    }

    return test()->call('POST', route('webhooks.moolre'), [], [], [], $headers, $raw);
}

function startPaystackCheckout(Order $order): Payment
{
    Http::fake(['api.paystack.co/transaction/initialize' => Http::response([
        'status' => true, 'message' => 'Authorization URL created',
        'data' => ['authorization_url' => 'https://checkout.paystack.com/abc123'],
    ])]);

    test()->post(route('public-orders.payments.store', $order->public_token))
        ->assertRedirect('https://checkout.paystack.com/abc123');

    return $order->payments()->where('status', PaymentAttemptStatus::Pending)->sole();
}

/**
 * @return array<string, mixed>
 */
function paystackCharge(Payment $payment, array $data = [], string $event = 'charge.success'): array
{
    return [
        'event' => $event,
        'data' => [
            'id' => 4099260516,
            'status' => $event === 'charge.success' ? 'success' : 'failed',
            'reference' => $payment->reference,
            'amount' => 30000,
            'currency' => 'GHS',
            'channel' => 'mobile_money',
            ...$data,
        ],
    ];
}

function sendPaystackWebhook(array $body, ?string $secret = 'sk_live_secret'): Illuminate\Testing\TestResponse
{
    $raw = json_encode($body, JSON_THROW_ON_ERROR);
    $headers = ['CONTENT_TYPE' => 'application/json'];

    if ($secret !== null) {
        $headers['HTTP_X_PAYSTACK_SIGNATURE'] = hash_hmac('sha512', $raw, $secret);
    }

    return test()->call('POST', route('webhooks.paystack'), [], [], [], $headers, $raw);
}
