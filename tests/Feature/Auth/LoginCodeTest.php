<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config(['services.arkesel.key' => 'test-key']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
});

function loginCodeSent(): string
{
    $message = Http::recorded()->map(fn (array $pair): string => $pair[0]->data()['message'])->last();

    preg_match('/code is (\d{6})\./', (string) $message, $matches);

    return $matches[1];
}

test('a code is sent to a registered number', function (): void {
    User::factory()->create(['phone' => '+233241234567']);

    $this->post(route('login-code.send'), ['phone' => '024 123 4567'])
        ->assertRedirect(route('login-code.show'))
        ->assertSessionHas('login_code.phone', '+233241234567');

    Http::assertSentCount(1);
});

test('no code is sent to an unknown number but the response is the same', function (): void {
    User::factory()->create(['phone' => '+233241234567']);

    $known = $this->post(route('login-code.send'), ['phone' => '0241234567']);
    $unknown = $this->flushSession()->post(route('login-code.send'), ['phone' => '0209999999']);

    Http::assertSentCount(1);
    expect($unknown->headers->get('Location'))->toBe($known->headers->get('Location'));
    $unknown->assertSessionHas('status', "If this number has an account, we've sent a code to it.");
    $unknown->assertSessionHas('login_code.phone', '+233209999999');
    $known->assertSessionHas('status', "If this number has an account, we've sent a code to it.");
});

test('a throttled request returns the same generic response', function (): void {
    User::factory()->create(['phone' => '+233241234567']);

    $this->post(route('login-code.send'), ['phone' => '0241234567']);
    $this->post(route('login-code.send'), ['phone' => '0241234567'])
        ->assertRedirect(route('login-code.show'))
        ->assertSessionHas('status', "If this number has an account, we've sent a code to it.")
        ->assertSessionHasNoErrors();
});

test('a correct code logs the user in', function (): void {
    $user = User::factory()->create(['phone' => '+233241234567']);

    $this->post(route('login-code.send'), ['phone' => '0241234567']);
    $this->post(route('login-code.store'), ['code' => loginCodeSent()])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('a correct code marks the phone verified', function (): void {
    $user = User::factory()->unverified()->create(['phone' => '+233241234567']);

    $this->post(route('login-code.send'), ['phone' => '0241234567']);
    $this->post(route('login-code.store'), ['code' => loginCodeSent()]);

    expect($user->refresh()->phone_verified_at)->not->toBeNull();
});

test('a wrong code does not log in', function (): void {
    User::factory()->create(['phone' => '+233241234567']);

    $this->post(route('login-code.send'), ['phone' => '0241234567']);
    $this->post(route('login-code.store'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('an unknown number cannot log in with any code', function (): void {
    $this->post(route('login-code.send'), ['phone' => '0209999999']);
    $this->post(route('login-code.store'), ['code' => '123456'])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('users with two factor are sent to the challenge after a correct code', function (): void {
    $user = User::factory()->withTwoFactor()->create(['phone' => '+233241234567']);

    $this->post(route('login-code.send'), ['phone' => '0241234567']);
    $this->post(route('login-code.store'), ['code' => loginCodeSent(), 'remember' => true])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $user->id)
        ->assertSessionHas('login.remember', true);

    $this->assertGuest();
    expect($user->refresh()->phone_verified_at)->not->toBeNull();
});

test('the code page redirects to login without a pending phone', function (): void {
    $this->get(route('login-code.show'))->assertRedirect(route('login'));
    $this->post(route('login-code.store'), ['code' => '123456'])->assertRedirect(route('login'));
});
