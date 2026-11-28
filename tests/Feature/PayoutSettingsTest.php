<?php

declare(strict_types=1);

use App\Enums\PayoutMethod;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PayoutDetailsChanged;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    configureMoolre();

    $this->business = Business::factory()->create(['name' => 'Kofi Threads', 'currency' => 'GHS']);
    $this->owner = payoutMember($this->business, Role::BUSINESS_OWNER);
});

function payoutMember(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

/**
 * @return array<string, string>
 */
function momoPayout(array $overrides = []): array
{
    return ['payout_method' => 'mobile_money', 'network' => 'mtn', 'account_number' => '024 123 4567', 'account_name' => 'Kofi Mensah', ...$overrides];
}

test('the owner saves a MoMo payout account without any provider call', function (): void {
    Http::fake();
    Notification::fake();

    $this->actingAs($this->owner)
        ->put(route('payouts.update'), momoPayout())
        ->assertRedirect(route('payouts.edit'));

    $business = $this->business->refresh();

    expect($business->payout_method)->toBe(PayoutMethod::MobileMoney)
        ->and($business->payout_bank_name)->toBe('MTN MoMo')
        ->and($business->payout_account_number)->toBe('0241234567')
        ->and($business->payout_account_name)->toBe('Kofi Mensah')
        ->and($business->getRawOriginal('payout_account_number'))->not->toContain('0241234567');

    Http::assertNothingSent();
    Notification::assertNothingSent();
});

test('the owner saves a bank payout account by bank name', function (): void {
    $this->actingAs($this->owner)
        ->put(route('payouts.update'), ['payout_method' => 'bank', 'bank_name' => 'GCB Bank', 'account_number' => '1234567890123', 'account_name' => 'Kofi Threads Ltd'])
        ->assertSessionHasNoErrors();

    expect($this->business->refresh())
        ->payout_method->toBe(PayoutMethod::Bank)
        ->payout_bank_name->toBe('GCB Bank');
});

test('changing existing payout details texts the owner with the masked new account', function (): void {
    Notification::fake();
    $this->actingAs($this->owner)->put(route('payouts.update'), momoPayout());

    $this->actingAs($this->owner)->put(route('payouts.update'), momoPayout(['network' => 'vod', 'account_number' => '0201239876']));

    Notification::assertSentTo(
        $this->owner,
        PayoutDetailsChanged::class,
        fn (PayoutDetailsChanged $notification): bool => str_contains($notification->toSms($this->owner)->content, '••••••9876')
            && ! str_contains($notification->toSms($this->owner)->content, '0201239876'),
    );
});

test('saving the same details again sends no alert', function (): void {
    Notification::fake();
    $this->actingAs($this->owner)->put(route('payouts.update'), momoPayout());
    $this->actingAs($this->owner)->put(route('payouts.update'), momoPayout());

    Notification::assertNothingSent();
});

test('payout details are validated', function (array $payload, string $field): void {
    $this->actingAs($this->owner)
        ->put(route('payouts.update'), momoPayout($payload))
        ->assertSessionHasErrors($field);

    expect($this->business->refresh()->payout_account_number)->toBeNull();
})->with([
    'unknown network' => [['network' => 'mpesa'], 'network'],
    'bank without a bank name' => [['payout_method' => 'bank', 'network' => null], 'bank_name'],
    'too short' => [['account_number' => '1234'], 'account_number'],
    'no account name' => [['account_name' => ''], 'account_name'],
    'unknown method' => [['payout_method' => 'crypto'], 'payout_method'],
]);

test('only the owner can see or change payouts', function (): void {
    $admin = payoutMember($this->business, Role::BUSINESS_ADMIN);

    $this->actingAs($admin)->get(route('payouts.edit'))->assertForbidden();
    $this->actingAs($admin)->put(route('payouts.update'), momoPayout())->assertForbidden();
});

test('the payouts page shows the masked account and the networks to choose from', function (): void {
    $this->business->forceFill([
        'payout_method' => PayoutMethod::MobileMoney,
        'payout_bank_name' => 'MTN MoMo',
        'payout_account_number' => '0241234567',
        'payout_account_name' => 'Kofi Mensah',
    ])->save();

    $this->actingAs($this->owner)->get(route('payouts.edit'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('settings/payouts')
            ->where('payout.account_number', '••••••4567')
            ->where('payout.network', 'mtn')
            ->where('networks.0.value', 'mtn')
            ->where('onlinePaymentsEnabled', true));
});

test('payout secrets never reach the browser through the business record', function (): void {
    $this->business->forceFill(['payout_account_number' => '0241234567'])->save();

    expect($this->business->refresh()->toArray())->not->toHaveKey('payout_account_number');
});

test('the payouts page lists the business recent payouts with their breakdown', function (): void {
    $payment = App\Models\Payment::factory()->for(App\Models\Order::factory()->for($this->business))->create(['amount' => '300.00']);
    App\Models\OrderPayout::factory()->for($payment)->create([
        'status' => App\Enums\OrderPayoutStatus::Paid, 'gross' => '300.00', 'commission' => '15.00', 'fee' => '5.50', 'net' => '279.50', 'paid_at' => now(),
    ]);
    App\Models\OrderPayout::factory()->create();

    $this->actingAs($this->owner)->get(route('payouts.edit'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('orderPayouts', 1)
            ->where('orderPayouts.0.order_number', $payment->order->order_number)
            ->where('orderPayouts.0.status', 'paid')
            ->where('orderPayouts.0.status_label', 'Paid')
            ->where('orderPayouts.0.gross', '300.00')
            ->where('orderPayouts.0.commission', '15.00')
            ->where('orderPayouts.0.fee', '5.50')
            ->where('orderPayouts.0.net', '279.50'));
});
