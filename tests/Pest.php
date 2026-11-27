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
