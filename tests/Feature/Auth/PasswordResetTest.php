<?php

declare(strict_types=1);

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config(['services.arkesel.key' => 'test-key']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
});

function resetCodeSent(): string
{
    $message = Http::recorded()->map(fn (array $pair): string => $pair[0]->data()['message'])->last();

    preg_match('/code is (\d{6})\./', (string) $message, $matches);

    return $matches[1];
}

test('the forgot password and reset screens render', function (): void {
    $this->get(route('password.request'))->assertOk();

    $this->get(route('password.reset'))->assertRedirect(route('password.request'));

    $this->withSession(['password_reset.phone' => '+233241234567'])
        ->get(route('password.reset'))
        ->assertOk();
});

test('reset code is sent to a registered number', function (): void {
    User::factory()->create(['phone' => '+233241234567']);

    $this->post(route('password.email'), ['phone' => '024 123 4567'])
        ->assertRedirect(route('password.reset'))
        ->assertSessionHas('password_reset.phone', '+233241234567');

    Http::assertSentCount(1);
    expect(Http::recorded()->last()[0]->data()['message'])->toContain('password reset code');
});

test('the response is the same for an unknown number', function (): void {
    User::factory()->create(['phone' => '+233241234567']);

    $known = $this->post(route('password.email'), ['phone' => '0241234567']);
    $unknown = $this->flushSession()->post(route('password.email'), ['phone' => '0209999999']);

    Http::assertSentCount(1);
    expect($unknown->headers->get('Location'))->toBe($known->headers->get('Location'));
    $unknown->assertSessionHas('status', "If this number has an account, we've sent a code to it.");
    $known->assertSessionHas('status', "If this number has an account, we've sent a code to it.");
});

test('a throttled request returns the same generic response', function (): void {
    User::factory()->create(['phone' => '+233241234567']);

    $this->post(route('password.email'), ['phone' => '0241234567']);
    $this->post(route('password.email'), ['phone' => '0241234567'])
        ->assertRedirect(route('password.reset'))
        ->assertSessionHasNoErrors();

    Http::assertSentCount(1);
});

test('a suspended user gets no code and looks like an unknown number', function (): void {
    User::factory()->create(['phone' => '+233241234567', 'status' => UserStatus::Suspended]);

    $this->post(route('password.email'), ['phone' => '0241234567'])
        ->assertRedirect(route('password.reset'))
        ->assertSessionHas('status', "If this number has an account, we've sent a code to it.");

    Http::assertNothingSent();
});

test('a correct code resets the password', function (): void {
    $user = User::factory()->create(['phone' => '+233241234567', 'password' => 'old-password-123']);

    $this->post(route('password.email'), ['phone' => '0241234567']);
    $this->post(route('password.update'), [
        'code' => resetCodeSent(),
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Your password has been reset. You can now log in.')
        ->assertSessionMissing('password_reset.phone');

    $this->assertGuest();
    expect(Hash::check('new-password-456', $user->refresh()->password))->toBeTrue();

    $this->post(route('login.store'), ['phone' => '0241234567', 'password' => 'new-password-456'])
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

test('a normal reset signs out other devices', function (): void {
    $user = User::factory()->create(['phone' => '+233241234567']);
    DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    $oldToken = $user->remember_token;

    $this->post(route('password.email'), ['phone' => '0241234567']);
    $this->post(route('password.update'), [
        'code' => resetCodeSent(),
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertSessionHasNoErrors();

    expect(DB::table('sessions')->where('id', 'other-device')->exists())->toBeFalse()
        ->and($user->refresh()->remember_token)->not->toBe($oldToken);
});

test('a wrong code does not reset', function (): void {
    $user = User::factory()->create(['phone' => '+233241234567', 'password' => 'old-password-123']);

    $this->post(route('password.email'), ['phone' => '0241234567']);
    $this->post(route('password.update'), [
        'code' => '000000',
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertSessionHasErrors('code');

    expect(Hash::check('old-password-123', $user->refresh()->password))->toBeTrue();
});

test('an invalid new password does not reset', function (): void {
    $user = User::factory()->create(['phone' => '+233241234567', 'password' => 'old-password-123']);

    $this->post(route('password.email'), ['phone' => '0241234567']);
    $this->post(route('password.update'), [
        'code' => resetCodeSent(),
        'password' => 'new-password-456',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors('password');

    expect(Hash::check('old-password-123', $user->refresh()->password))->toBeTrue();
});

test('an unknown number cannot reset with any code', function (): void {
    $this->post(route('password.email'), ['phone' => '0209999999']);
    $this->post(route('password.update'), [
        'code' => '123456',
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertSessionHasErrors('code');
});

test('a suspended user cannot reset with a code', function (): void {
    $user = User::factory()->create(['phone' => '+233241234567', 'password' => 'old-password-123']);

    $this->post(route('password.email'), ['phone' => '0241234567']);
    $user->update(['status' => UserStatus::Suspended]);

    $this->post(route('password.update'), [
        'code' => resetCodeSent(),
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertSessionHasErrors('code');

    expect(Hash::check('old-password-123', $user->refresh()->password))->toBeTrue();
});

test('a passwordless user can set a password through reset', function (): void {
    $user = User::factory()->withoutPassword()->create(['phone' => '+233241234567']);

    $this->post(route('password.email'), ['phone' => '0241234567']);
    $this->post(route('password.update'), [
        'code' => resetCodeSent(),
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertRedirect(route('login'));

    expect(Hash::check('new-password-456', $user->refresh()->password))->toBeTrue();
});

test('resetting an unverified account claims it and removes what the squatter set up', function (): void {
    $user = User::factory()->unverified()->withTwoFactor()->create([
        'phone' => '+233241234567',
        'password' => 'squatter-password',
        'email' => 'squatter@example.com',
    ]);
    DB::table('sessions')->insert(['id' => 'squatter', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    $this->post(route('password.email'), ['phone' => '0241234567']);
    $this->post(route('password.update'), [
        'code' => resetCodeSent(),
        'password' => 'owner-password-1',
        'password_confirmation' => 'owner-password-1',
    ])->assertRedirect(route('login'));

    $user->refresh();
    expect(Hash::check('owner-password-1', $user->password))->toBeTrue()
        ->and($user->phone_verified_at)->not->toBeNull()
        ->and($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->email)->toBeNull()
        ->and(DB::table('sessions')->where('id', 'squatter')->exists())->toBeFalse();
});

test('the reset code page redirects without a pending phone', function (): void {
    $this->post(route('password.update'), [
        'code' => '123456',
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])->assertRedirect(route('password.request'));
});
