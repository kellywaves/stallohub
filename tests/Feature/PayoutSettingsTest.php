<?php

declare(strict_types=1);

use App\Enums\PayoutMethod;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    config(['services.paystack.secret_key' => 'sk_test_secret', 'services.paystack.platform_commission_percent' => 0]);

    $this->business = Business::factory()->create(['name' => 'Kofi Threads', 'currency' => 'GHS']);
    $this->owner = payoutMember($this->business, Role::BUSINESS_OWNER);

    Http::fake([
        'api.paystack.co/bank*' => Http::response(['status' => true, 'data' => [
            ['code' => 'MTN', 'name' => 'MTN', 'active' => true],
            ['code' => 'VOD', 'name' => 'Telecel Cash', 'active' => true],
        ]]),
    ]);
});

function fakeSubaccountAccepted(): void
{
    Http::fake([
        'api.paystack.co/subaccount' => Http::response(['status' => true, 'data' => [
            'subaccount_code' => 'ACCT_new', 'account_name' => 'KOFI MENSAH',
        ]]),
        'api.paystack.co/subaccount/*' => Http::response(['status' => true, 'data' => [
            'subaccount_code' => 'ACCT_existing', 'account_name' => 'KOFI MENSAH',
        ]]),
    ]);
}

function payoutMember(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

test('the owner registers a MoMo payout account as a Paystack subaccount', function (): void {
    fakeSubaccountAccepted();

    $this->actingAs($this->owner)
        ->put(route('payouts.update'), ['payout_method' => 'mobile_money', 'bank_code' => 'MTN', 'account_number' => '024 123 4567'])
        ->assertRedirect(route('payouts.edit'));

    $business = $this->business->refresh();

    expect($business->paystack_subaccount_code)->toBe('ACCT_new')
        ->and($business->payout_method)->toBe(PayoutMethod::MobileMoney)
        ->and($business->payout_bank_name)->toBe('MTN')
        ->and($business->payout_account_number)->toBe('0241234567')
        ->and($business->payout_account_name)->toBe('KOFI MENSAH')
        ->and($business->acceptsOnlinePayments())->toBeTrue()
        ->and($business->getRawOriginal('payout_account_number'))->not->toContain('0241234567');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://api.paystack.co/subaccount'
        && $request['business_name'] === 'Kofi Threads'
        && $request['settlement_bank'] === 'MTN'
        && $request['account_number'] === '0241234567'
        && $request['percentage_charge'] === 0.0);
});

test('changing payout details updates the existing subaccount', function (): void {
    fakeSubaccountAccepted();
    $this->business->forceFill(['paystack_subaccount_code' => 'ACCT_existing'])->save();

    $this->actingAs($this->owner)
        ->put(route('payouts.update'), ['payout_method' => 'mobile_money', 'bank_code' => 'VOD', 'account_number' => '0201234567'])
        ->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === 'https://api.paystack.co/subaccount/ACCT_existing');

    expect($this->business->refresh()->payout_bank_name)->toBe('Telecel Cash');
});

test('payout details are validated', function (array $payload, string $field): void {
    fakeSubaccountAccepted();

    $this->actingAs($this->owner)
        ->put(route('payouts.update'), [...['payout_method' => 'mobile_money', 'bank_code' => 'MTN', 'account_number' => '0241234567'], ...$payload])
        ->assertSessionHasErrors($field);

    expect($this->business->refresh()->paystack_subaccount_code)->toBeNull();
})->with([
    'unknown network' => [['bank_code' => 'FAKE'], 'bank_code'],
    'too short' => [['account_number' => '1234'], 'account_number'],
    'unknown method' => [['payout_method' => 'crypto'], 'payout_method'],
]);

test('a Paystack rejection is shown on the account number', function (): void {
    Http::fake(['api.paystack.co/subaccount' => Http::response(['status' => false, 'message' => 'Account number is invalid'], 400)]);

    $this->actingAs($this->owner)
        ->put(route('payouts.update'), ['payout_method' => 'mobile_money', 'bank_code' => 'MTN', 'account_number' => '0241234567'])
        ->assertSessionHasErrors(['account_number' => 'Account number is invalid']);

    expect($this->business->refresh()->paystack_subaccount_code)->toBeNull();
});

test('only the owner can see or change payouts', function (): void {
    $admin = payoutMember($this->business, Role::BUSINESS_ADMIN);

    $this->actingAs($admin)->get(route('payouts.edit'))->assertForbidden();
    $this->actingAs($admin)
        ->put(route('payouts.update'), ['payout_method' => 'mobile_money', 'bank_code' => 'MTN', 'account_number' => '0241234567'])
        ->assertForbidden();

    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/subaccount'));
});

test('the payouts page shows the masked account and loads providers lazily', function (): void {
    $this->business->forceFill([
        'payout_method' => PayoutMethod::MobileMoney,
        'payout_bank_code' => 'MTN',
        'payout_bank_name' => 'MTN',
        'payout_account_number' => '0241234567',
        'paystack_subaccount_code' => 'ACCT_existing',
    ])->save();

    $this->actingAs($this->owner)->get(route('payouts.edit'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('settings/payouts')
            ->where('payout.account_number', '••••••4567')
            ->where('payout.is_active', true)
            ->missing('providers')
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload
                ->where('providers.mobile_money.0.code', 'MTN')));
});

test('payout secrets never reach the browser through the business record', function (): void {
    $this->business->forceFill(['payout_account_number' => '0241234567', 'paystack_subaccount_code' => 'ACCT_x'])->save();

    expect($this->business->refresh()->toArray())
        ->not->toHaveKey('payout_account_number')
        ->not->toHaveKey('paystack_subaccount_code');
});
