<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config(['services.arkesel.key' => 'test-key']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
});

function lastSentCode(): string
{
    $message = Http::recorded()->map(fn (array $pair): string => $pair[0]->data()['message'])->last();

    preg_match('/code is (\d{6})\./', (string) $message, $matches);

    return $matches[1];
}

test('registration works without an email', function (): void {
    $this->post(route('register.store'), [
        'name' => 'Kofi Mensah',
        'phone' => '024 111 1111',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('phone-verification.show'));

    $user = User::query()->sole();

    expect($user->phone)->toBe('+233241111111')
        ->and($user->email)->toBeNull();
    $this->assertAuthenticatedAs($user);
});

test('registration sends a verification code', function (): void {
    $this->post(route('register.store'), [
        'name' => 'Kofi Mensah',
        'phone' => '024 111 1111',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['recipients'] === ['233241111111']
        && str_contains($request['message'], 'verification code'));
});

test('registration still succeeds when the code cannot be sent', function (): void {
    Http::swap(new Factory);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'error'], 500)]);

    $this->post(route('register.store'), [
        'name' => 'Kofi Mensah',
        'phone' => '024 111 1111',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('phone-verification.show'));

    expect(User::query()->count())->toBe(1);
});

test('unverified users are sent to verify their phone', function (): void {
    $this->actingAs(User::factory()->unverified()->create());

    $this->get(route('onboarding.show'))->assertRedirect(route('phone-verification.show'));
    $this->get(route('dashboard'))->assertRedirect(route('phone-verification.show'));
});

test('the verify page shows a masked phone number', function (): void {
    $this->actingAs(User::factory()->unverified()->create(['phone' => '+233241111111']))
        ->get(route('phone-verification.show'))
        ->assertInertia(fn ($page) => $page->component('auth/verify-phone')->where('phone', '+233 24 ••• 1111'));
});

test('verified users are sent away from the verify page', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('phone-verification.show'))
        ->assertRedirect(route('dashboard'));
});

test('a correct code verifies the phone', function (): void {
    $user = User::factory()->unverified()->create(['phone' => '+233241111111']);

    $this->actingAs($user)->post(route('phone-verification.send'))->assertRedirect();

    $this->post(route('phone-verification.store'), ['code' => lastSentCode()])
        ->assertRedirect(route('onboarding.show'));

    expect($user->refresh()->phone_verified_at)->not->toBeNull();
});

test('a wrong code does not verify', function (): void {
    $user = User::factory()->unverified()->create(['phone' => '+233241111111']);

    $this->actingAs($user)->post(route('phone-verification.send'));

    $this->post(route('phone-verification.store'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    expect($user->refresh()->phone_verified_at)->toBeNull();
});

test('resending too soon is throttled', function (): void {
    $this->actingAs(User::factory()->unverified()->create(['phone' => '+233241111111']));

    $this->post(route('phone-verification.send'))->assertSessionHasNoErrors();
    $this->post(route('phone-verification.send'))
        ->assertSessionHasErrors(['code' => 'Please wait before requesting another code.']);
});

test('a failed sms is reported on the code field', function (): void {
    Http::swap(new Factory);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'error'], 500)]);

    $this->actingAs(User::factory()->unverified()->create(['phone' => '+233241111111']))
        ->post(route('phone-verification.send'))
        ->assertSessionHasErrors(['code' => "We couldn't send the code. Try again."]);
});

test('verified users can reach onboarding', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('onboarding.show'))
        ->assertOk();
});
