<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function (): void {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function (): void {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function (): void {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'phone' => '024 123 4567',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('phone-verification.show', absolute: false));

    expect(User::query()->sole()->phone)->toBe('+233241234567')
        ->and(User::query()->sole()->phone_verified_at)->toBeNull();
});

test('an email is optional but must be valid when given', function (): void {
    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'not-an-email',
        'phone' => '024 123 4567',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('email');

    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '024 123 4567',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('phone-verification.show'));

    expect(User::query()->sole()->email)->toBe('test@example.com');
});

test('registration needs a phone number that is not already registered', function (): void {
    User::factory()->create(['phone' => '+233241234567']);

    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '0241234567',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('phone');

    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('phone');

    $this->assertGuest();
});
