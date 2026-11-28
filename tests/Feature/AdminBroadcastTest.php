<?php

declare(strict_types=1);

use App\Enums\BroadcastStatus;
use App\Enums\BusinessStatus;
use App\Jobs\SendBroadcast;
use App\Models\Broadcast;
use App\Models\Business;
use App\Models\Role;
use App\Models\SmsCreditTransaction;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    config(['services.sms.driver' => 'arkesel', 'services.arkesel.key' => 'test-key', 'services.arkesel.sender_id' => 'StalloHub']);

    $this->admin = User::factory()->create();
    setPermissionsTeamId(null);
    $this->admin->assignRole(Role::SUPER_ADMIN);
});

test('a super-admin texts all active businesses for free', function (): void {
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
    Business::factory()->create(['status' => BusinessStatus::Active, 'phone' => '+233241111111']);
    Business::factory()->create(['status' => BusinessStatus::Paused, 'phone' => '+233241111112']);

    $this->actingAs($this->admin)
        ->post(route('admin.broadcasts.store'), ['body' => 'Hello {business_name}', 'audience' => ['type' => 'businesses']])
        ->assertRedirect(route('admin.broadcasts.show', Broadcast::query()->sole()));

    $broadcast = Broadcast::query()->sole();

    expect($broadcast->business_id)->toBeNull()
        ->and($broadcast->status)->toBe(BroadcastStatus::Sent)
        ->and($broadcast->recipients_count)->toBe(1)
        ->and(SmsCreditTransaction::query()->exists())->toBeFalse();

    Http::assertSent(fn (Request $request): bool => $request['recipients'] === ['233241111111'] && $request['sender'] === 'StalloHub');
});

test('a super-admin can choose which business statuses to reach', function (): void {
    Bus::fake([SendBroadcast::class]);

    $this->actingAs($this->admin)
        ->post(route('admin.broadcasts.store'), ['body' => 'Your store is paused', 'audience' => ['type' => 'businesses', 'statuses' => ['paused']]])
        ->assertSessionHasNoErrors();

    expect(Broadcast::query()->sole()->audience)->toBe(['type' => 'businesses', 'statuses' => ['paused']]);
});

test('platform broadcast input is validated', function (array $payload, string $field): void {
    $this->actingAs($this->admin)
        ->post(route('admin.broadcasts.store'), $payload)
        ->assertSessionHasErrors($field);

    expect(Broadcast::query()->exists())->toBeFalse();
})->with([
    'the customers audience' => [['body' => 'Hi', 'audience' => ['type' => 'customers']], 'audience.type'],
    'an unknown status' => [['body' => 'Hi', 'audience' => ['type' => 'businesses', 'statuses' => ['gone']]], 'audience.statuses.0'],
    'an unknown placeholder' => [['body' => 'Hi {nickname}', 'audience' => ['type' => 'businesses']], 'body'],
]);

test('the admin list shows platform broadcasts only', function (): void {
    Broadcast::factory()->create(['business_id' => null, 'body' => 'Platform']);
    Broadcast::factory()->create(['body' => 'A vendor']);

    $this->actingAs($this->admin)->get(route('admin.broadcasts.index'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('admin/broadcasts/index')
            ->has('broadcasts.data', 1)
            ->where('broadcasts.data.0.body', 'Platform'));
});

test('the admin show page refuses a vendor broadcast', function (): void {
    $this->actingAs($this->admin)->get(route('admin.broadcasts.show', Broadcast::factory()->create()))->assertNotFound();
});

test('a scheduled platform broadcast can be cancelled', function (): void {
    $broadcast = Broadcast::factory()->create(['business_id' => null, 'scheduled_at' => now()->addDay()]);

    $this->actingAs($this->admin)->post(route('admin.broadcasts.cancel', $broadcast))->assertRedirect();

    expect($broadcast->refresh()->status)->toBe(BroadcastStatus::Cancelled);
});

test('a business owner cannot open admin broadcasts', function (): void {
    $business = Business::factory()->create();
    $owner = User::factory()->create();
    $business->members()->attach($owner);
    setPermissionsTeamId($business->id);
    $owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);

    $this->actingAs($owner)->get(route('admin.broadcasts.index'))->assertForbidden();
    $this->actingAs($owner)->post(route('admin.broadcasts.store'), ['body' => 'Hi', 'audience' => ['type' => 'businesses']])->assertForbidden();
});
