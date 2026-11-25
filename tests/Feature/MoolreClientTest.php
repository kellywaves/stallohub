<?php

declare(strict_types=1);

use App\Actions\Moolre\DisableSandboxInProduction;
use App\Models\Business;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config([
        'services.moolre.enabled' => true,
        'services.moolre.base_url' => 'https://api.moolre.com',
        'services.moolre.user' => 'stallohub',
        'services.moolre.public_key' => 'pub-key',
        'services.moolre.webhook_secret' => 'whsec',
        'services.moolre.account_number' => '1000000000001',
    ]);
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
