<?php

declare(strict_types=1);

use App\Actions\AddSmsCredits;
use App\Enums\BroadcastStatus;
use App\Enums\DeliveryStatus;
use App\Enums\SmsCreditReason;
use App\Jobs\SendBroadcast;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    Bus::fake([SendBroadcast::class]);

    $this->business = Business::factory()->create(['name' => 'Kofi Kicks']);
    $this->owner = broadcastMember($this->business, Role::BUSINESS_OWNER);
    Customer::factory()->for($this->business)->create(['phone' => '+233241111111']);
    Customer::factory()->for($this->business)->create(['phone' => '+233241111112']);
});

function broadcastMember(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

function broadcastCredits(Business $business, int $credits): void
{
    app(AddSmsCredits::class)->handle($business, $credits, SmsCreditReason::Adjustment);
}

/**
 * @return array<string, mixed>
 */
function broadcastPayload(array $overrides = []): array
{
    return ['body' => 'Sale today, {first_name}', 'audience' => ['type' => 'customers'], ...$overrides];
}

test('an owner schedules a broadcast to their customers', function (): void {
    broadcastCredits($this->business, 10);

    $response = $this->actingAs($this->owner)->post(route('broadcasts.store'), broadcastPayload(['send_at' => now()->addDay()->toIso8601String()]));

    $broadcast = Broadcast::query()->sole();

    $response->assertRedirect(route('broadcasts.show', $broadcast));

    expect($broadcast->business_id)->toBe($this->business->id)
        ->and($broadcast->status)->toBe(BroadcastStatus::Scheduled)
        ->and($broadcast->body)->toBe('Sale today, {first_name}')
        ->and($broadcast->created_by)->toBe($this->owner->id)
        ->and($broadcast->scheduled_at->toIso8601String())->toBe(now()->addDay()->toIso8601String());

    Bus::assertNotDispatched(SendBroadcast::class);
});

test('a broadcast without a send time starts straight away', function (): void {
    broadcastCredits($this->business, 10);

    $this->actingAs($this->owner)->post(route('broadcasts.store'), broadcastPayload())->assertSessionHasNoErrors();

    Bus::assertDispatched(SendBroadcast::class, fn (SendBroadcast $job): bool => $job->broadcast->is(Broadcast::query()->sole()));
});

test('a broadcast is refused when the estimate exceeds the credit balance', function (): void {
    broadcastCredits($this->business, 1);

    $this->actingAs($this->owner)
        ->post(route('broadcasts.store'), broadcastPayload())
        ->assertSessionHasErrors(['body' => 'This needs about 2 credits and you have 1. Buy more credits first.']);

    expect(Broadcast::query()->exists())->toBeFalse();
});

test('broadcast input is validated', function (array $overrides, string $field, string $message): void {
    broadcastCredits($this->business, 100);

    $this->actingAs($this->owner)
        ->post(route('broadcasts.store'), broadcastPayload($overrides))
        ->assertSessionHasErrors([$field => $message]);

    expect(Broadcast::query()->exists())->toBeFalse();
})->with([
    'an unknown placeholder' => [['body' => 'Hi {nickname}'], 'body', 'Unknown placeholder {nickname}.'],
    'too long' => [['body' => str_repeat('a', 481)], 'body', 'The body field must not be greater than 480 characters.'],
    'a send time in the past' => [['send_at' => '2020-01-01 10:00'], 'send_at', 'Choose a time in the future.'],
    'the businesses audience' => [['audience' => ['type' => 'businesses']], 'audience.type', 'The selected audience.type is invalid.'],
]);

test('a message that would pass 480 characters once filled in is refused', function (): void {
    broadcastCredits($this->business, 100);

    $this->actingAs($this->owner)
        ->post(route('broadcasts.store'), broadcastPayload(['body' => str_repeat('a', 460).' {name}']))
        ->assertSessionHasErrors(['body' => 'With your shop name and long names filled in, this could reach 498 characters. Keep it to 480.']);
});

test('the estimate returns recipients, segments and credits', function (): void {
    $this->actingAs($this->owner)
        ->postJson(route('broadcasts.estimate'), ['body' => 'Sale today', 'audience' => ['type' => 'customers']])
        ->assertOk()
        ->assertExactJson(['recipients' => 2, 'segments_per_message' => 1, 'credits' => 2, 'balance' => 0]);
});

test('the show page lists recipients and filters the failed ones', function (): void {
    $broadcast = Broadcast::factory()->for($this->business)->create(['status' => BroadcastStatus::Sent]);
    BroadcastRecipient::factory()->for($broadcast)->create(['name' => 'Ama', 'status' => DeliveryStatus::Sent]);
    BroadcastRecipient::factory()->for($broadcast)->create(['name' => 'Kwame', 'status' => DeliveryStatus::Failed, 'error' => 'Invalid number']);

    $this->actingAs($this->owner)->get(route('broadcasts.show', [$broadcast, 'delivery' => 'failed']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('broadcasts/show')
            ->where('broadcast.status', 'sent')
            ->has('recipients.data', 1)
            ->where('recipients.data.0.name', 'Kwame')
            ->where('recipients.data.0.error', 'Invalid number'));
});

test('the list shows only this business broadcasts', function (): void {
    Broadcast::factory()->for($this->business)->create(['body' => 'Ours']);
    Broadcast::factory()->create(['body' => 'Theirs']);
    Broadcast::factory()->create(['business_id' => null, 'body' => 'Platform']);

    $this->actingAs($this->owner)->get(route('broadcasts.index'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('broadcasts/index')
            ->has('broadcasts.data', 1)
            ->where('broadcasts.data.0.body', 'Ours'));
});

test('another business broadcast answers 404', function (): void {
    $foreign = Broadcast::factory()->create();

    $this->actingAs($this->owner)->get(route('broadcasts.show', $foreign))->assertNotFound();
    $this->actingAs($this->owner)->post(route('broadcasts.cancel', $foreign))->assertNotFound();
});

test('staff cannot see or send broadcasts', function (): void {
    $staff = broadcastMember($this->business, Role::STAFF);

    $this->actingAs($staff)->get(route('broadcasts.index'))->assertForbidden();
    $this->actingAs($staff)->post(route('broadcasts.store'), broadcastPayload())->assertForbidden();
});

test('a scheduled broadcast can be cancelled', function (): void {
    $broadcast = Broadcast::factory()->for($this->business)->create(['scheduled_at' => now()->addDay()]);

    $this->actingAs($this->owner)->post(route('broadcasts.cancel', $broadcast))->assertRedirect();

    expect($broadcast->refresh()->status)->toBe(BroadcastStatus::Cancelled);
});

test('a broadcast that already started cannot be cancelled', function (): void {
    $broadcast = Broadcast::factory()->for($this->business)->create(['status' => BroadcastStatus::Sending]);

    $this->actingAs($this->owner)
        ->post(route('broadcasts.cancel', $broadcast))
        ->assertSessionHasErrors(['broadcast' => 'This broadcast already started, so it can no longer be cancelled.']);

    expect($broadcast->refresh()->status)->toBe(BroadcastStatus::Sending);
});
