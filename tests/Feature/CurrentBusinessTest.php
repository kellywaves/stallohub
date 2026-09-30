<?php

declare(strict_types=1);

use App\Actions\SwitchCurrentBusiness;
use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::middleware('web')->get('/_test/current-business', fn (): array => [
        'business_id' => getPermissionsTeamId(),
    ]);
});

test('the first business the user joined is used when the session has none', function (): void {
    $user = User::factory()->create();
    [$first, $second] = Business::factory()->count(2)->create();
    $user->businesses()->attach($first, ['created_at' => now()->subDay()]);
    $user->businesses()->attach($second, ['created_at' => now()]);

    $this->actingAs($user)
        ->get('/_test/current-business')
        ->assertJson(['business_id' => $first->id])
        ->assertSessionHas(SwitchCurrentBusiness::SESSION_KEY, $first->id);
});

test('the business stored in the session is used', function (): void {
    $user = User::factory()->create();
    [$first, $second] = Business::factory()->count(2)->create();
    $user->businesses()->attach([$first->id, $second->id]);

    $this->actingAs($user)
        ->withSession([SwitchCurrentBusiness::SESSION_KEY => $second->id])
        ->get('/_test/current-business')
        ->assertJson(['business_id' => $second->id]);
});

test('a business the user is not a member of is ignored', function (): void {
    $user = User::factory()->create();
    $membership = Business::factory()->create();
    $user->businesses()->attach($membership);

    $this->actingAs($user)
        ->withSession([SwitchCurrentBusiness::SESSION_KEY => Business::factory()->create()->id])
        ->get('/_test/current-business')
        ->assertJson(['business_id' => $membership->id])
        ->assertSessionHas(SwitchCurrentBusiness::SESSION_KEY, $membership->id);
});

test('a user without businesses has no current business', function (): void {
    $this->actingAs(User::factory()->create())
        ->withSession([SwitchCurrentBusiness::SESSION_KEY => Business::factory()->create()->id])
        ->get('/_test/current-business')
        ->assertJson(['business_id' => null])
        ->assertSessionMissing(SwitchCurrentBusiness::SESSION_KEY);
});

test('switching stores the business in the session', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->create();
    $user->businesses()->attach($business);

    app(SwitchCurrentBusiness::class)->handle($user, $business);

    expect(session(SwitchCurrentBusiness::SESSION_KEY))->toBe($business->id)
        ->and(getPermissionsTeamId())->toBe($business->id);
});

test('switching to a business the user does not belong to is refused', function (): void {
    app(SwitchCurrentBusiness::class)->handle(User::factory()->create(), Business::factory()->create());
})->throws(AuthorizationException::class);
