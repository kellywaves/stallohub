<?php

declare(strict_types=1);

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;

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

    Http::assertSentCount(1);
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
    Event::fake([TwoFactorAuthenticationChallenged::class]);
    $user = User::factory()->withTwoFactor()->create(['phone' => '+233241234567']);

    $this->post(route('login-code.send'), ['phone' => '0241234567']);
    $this->post(route('login-code.store'), ['code' => loginCodeSent(), 'remember' => true])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $user->id)
        ->assertSessionHas('login.remember', true);

    $this->assertGuest();
    Event::assertDispatched(TwoFactorAuthenticationChallenged::class);
    expect($user->refresh()->phone_verified_at)->not->toBeNull();
});

test('the code page redirects to login without a pending phone', function (): void {
    $this->get(route('login-code.show'))->assertRedirect(route('login'));
    $this->post(route('login-code.store'), ['code' => '123456'])->assertRedirect(route('login'));
});

test('claiming an unverified account by code removes everything the squatter set up', function (): void {
    $user = User::factory()->unverified()->withTwoFactor()->create([
        'phone' => '+233241234567',
        'password' => 'password',
        'email' => 'squatter@example.com',
    ]);
    DB::table('sessions')->insert(['id' => 'squatter', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    DB::table('passkeys')->insert([
        'user_id' => $user->id, 'name' => 'Squatter key', 'credential_id' => 'abc', 'credential' => '{}',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('password_reset_tokens')->insert(['email' => 'squatter@example.com', 'token' => 'x', 'created_at' => now()]);
    $oldToken = $user->remember_token;

    $this->post(route('login-code.send'), ['phone' => '0241234567']);
    $this->post(route('login-code.store'), ['code' => loginCodeSent()])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    $user->refresh();
    expect($user->password)->toBeNull()
        ->and($user->phone_verified_at)->not->toBeNull()
        ->and($user->remember_token)->not->toBe($oldToken)
        ->and($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->email)->toBeNull()
        ->and($user->email_verified_at)->toBeNull()
        ->and(DB::table('sessions')->where('id', 'squatter')->exists())->toBeFalse()
        ->and(DB::table('passkeys')->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(DB::table('password_reset_tokens')->where('email', 'squatter@example.com')->exists())->toBeFalse();

    auth()->logout();
    $this->post(route('login.store'), ['phone' => '0241234567', 'password' => 'password'])
        ->assertSessionHasErrors();
    $this->assertGuest();
});

test('a suspended user cannot log in by any guard login such as a passkey', function (): void {
    $user = User::factory()->create(['status' => UserStatus::Suspended]);

    expect(fn () => auth()->login($user))->toThrow(ValidationException::class);
    $this->assertGuest();
});

test('a suspended user gets no code and looks like an unknown number', function (): void {
    User::factory()->create(['phone' => '+233241234567', 'status' => UserStatus::Suspended]);

    $this->post(route('login-code.send'), ['phone' => '0241234567'])
        ->assertRedirect(route('login-code.show'))
        ->assertSessionHas('status', "If this number has an account, we've sent a code to it.");

    Http::assertNothingSent();
});

test('a suspended user cannot log in with a code', function (): void {
    $user = User::factory()->create(['phone' => '+233241234567']);

    $this->post(route('login-code.send'), ['phone' => '0241234567']);
    $user->update(['status' => UserStatus::Suspended]);

    $this->post(route('login-code.store'), ['code' => loginCodeSent()])
        ->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('a suspended user cannot log in with a password', function (): void {
    User::factory()->create(['phone' => '+233241234567', 'password' => 'password', 'status' => UserStatus::Suspended]);

    $this->post(route('login.store'), ['phone' => '0241234567', 'password' => 'password'])
        ->assertSessionHasErrors();
    $this->assertGuest();
});

test('ticking remember me as a browser checkbox logs the user in and remembers them', function (): void {
    $user = User::factory()->create(['phone' => '+233241234567']);

    $this->post(route('login-code.send'), ['phone' => '0241234567']);

    $this->post(route('login-code.store'), ['code' => loginCodeSent(), 'remember' => 'on'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->remember_token)->not->toBeNull();
});
