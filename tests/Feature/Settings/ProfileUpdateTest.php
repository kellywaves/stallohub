<?php

declare(strict_types=1);

use App\Enums\OneTimeCodePurpose;
use App\Models\OneTimeCode;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config(['services.arkesel.key' => 'test-key']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
});

test('profile page is displayed', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

test('profile information can be updated', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User')
        ->and($user->email)->toBe('test@example.com')
        ->and($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when the email address is unchanged', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    $this->assertSoftDeleted($user);
});

test('correct password must be provided to delete account', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});

test('email can be removed from the profile', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => '',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh())
        ->email->toBeNull()
        ->email_verified_at->toBeNull();
});

test('the profile form cannot change the phone number', function (): void {
    $user = User::factory()->create(['phone' => '+233241111111']);

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'phone' => '+233242222222',
    ]);

    expect($user->refresh()->phone)->toBe('+233241111111');
});

test('changing phone sends a code to the new number and does not change it yet', function (): void {
    $user = User::factory()->create(['phone' => '+233241111111']);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('phone-change.send'), ['phone' => '024 222 2222', 'password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('phone_change.phone', '+233242222222');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['recipients'] === ['233242222222']);

    expect($user->refresh()->phone)->toBe('+233241111111')
        ->and(OneTimeCode::query()->where('phone', '+233242222222')->where('purpose', OneTimeCodePurpose::Verify)->exists())->toBeTrue();
});

test('a correct code switches the phone', function (): void {
    $user = User::factory()->create(['phone' => '+233241111111', 'phone_verified_at' => now()->subDay()]);
    OneTimeCode::query()->create([
        'phone' => '+233242222222',
        'purpose' => OneTimeCodePurpose::Verify,
        'code_hash' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(5),
    ]);

    $this->actingAs($user)
        ->withSession(['phone_change.phone' => '+233242222222'])
        ->from(route('profile.edit'))
        ->put(route('phone-change.update'), ['code' => '123456'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'))
        ->assertSessionMissing('phone_change.phone');

    $user->refresh();

    expect($user->phone)->toBe('+233242222222')
        ->and($user->phone_verified_at->isToday())->toBeTrue()
        ->and($user->phone_verified_at->gt(now()->subMinute()))->toBeTrue();
});

test('a wrong code leaves the phone unchanged', function (): void {
    $user = User::factory()->create(['phone' => '+233241111111']);
    OneTimeCode::query()->create([
        'phone' => '+233242222222',
        'purpose' => OneTimeCodePurpose::Verify,
        'code_hash' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(5),
    ]);

    $this->actingAs($user)
        ->withSession(['phone_change.phone' => '+233242222222'])
        ->from(route('profile.edit'))
        ->put(route('phone-change.update'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    expect($user->refresh()->phone)->toBe('+233241111111');
});

test('a phone already in use is rejected', function (): void {
    User::factory()->create(['phone' => '+233242222222']);
    $user = User::factory()->create(['phone' => '+233241111111']);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('phone-change.send'), ['phone' => '0242222222', 'password' => 'password'])
        ->assertSessionHasErrors('phone');

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('phone-change.send'), ['phone' => '0241111111', 'password' => 'password'])
        ->assertSessionHasErrors('phone');

    Http::assertNothingSent();
});

test('changing phone needs the current password when the account has one', function (): void {
    $user = User::factory()->create(['phone' => '+233241111111']);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('phone-change.send'), ['phone' => '0242222222', 'password' => 'wrong-password'])
        ->assertSessionHasErrors('password')
        ->assertSessionMissing('phone_change.phone');

    Http::assertNothingSent();
});

test('a passwordless user can change phone without a password', function (): void {
    $user = User::factory()->withoutPassword()->create(['phone' => '+233241111111']);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('phone-change.send'), ['phone' => '0242222222'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('phone_change.phone', '+233242222222');
});

test('switching phone signs out other devices and texts the old number', function (): void {
    $user = User::factory()->create(['phone' => '+233241111111', 'remember_token' => 'old-token']);
    DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    OneTimeCode::query()->create([
        'phone' => '+233242222222',
        'purpose' => OneTimeCodePurpose::Verify,
        'code_hash' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(5),
    ]);

    $this->actingAs($user)
        ->withSession(['phone_change.phone' => '+233242222222'])
        ->put(route('phone-change.update'), ['code' => '123456'])
        ->assertSessionHasNoErrors();

    expect(DB::table('sessions')->where('id', 'other-device')->exists())->toBeFalse()
        ->and($user->refresh()->remember_token)->not->toBe('old-token');

    Http::assertSent(fn (Request $request): bool => $request['recipients'] === ['233241111111']
        && str_contains((string) $request['message'], 'phone number was changed'));
});
