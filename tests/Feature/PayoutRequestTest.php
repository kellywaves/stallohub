<?php

declare(strict_types=1);

use App\Actions\BusinessPayoutBalance;
use App\Enums\PaymentProvider;
use App\Enums\PayoutMethod;
use App\Enums\PayoutRequestStatus;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    configureMoolre();
    config(['services.payouts.commission_percent' => 10]);

    $this->business = Business::factory()->create(['currency' => 'GHS']);
    $this->business->forceFill([
        'payout_method' => PayoutMethod::MobileMoney,
        'payout_bank_name' => 'MTN MoMo',
        'payout_account_number' => '0241234567',
        'payout_account_name' => 'Kofi Mensah',
    ])->save();

    $this->owner = User::factory()->create();
    $this->business->members()->attach($this->owner);
    setPermissionsTeamId($this->business->id);
    $this->owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);
});

function paidOnline(Business $business, string $amount, array $attributes = []): Payment
{
    return Payment::factory()
        ->for(Order::factory()->for($business)->state(['total' => $amount]))
        ->successful()
        ->create(['provider' => PaymentProvider::Moolre, 'amount' => $amount, ...$attributes]);
}

function requestPayout(User $user, string $amount): Illuminate\Testing\TestResponse
{
    return test()->actingAs($user)->from(route('payouts.edit'))->post(route('payouts.requests.store'), ['amount' => $amount]);
}

test('the balance is online sales minus commission and refunds owed', function (): void {
    paidOnline($this->business, '100.00');
    paidOnline($this->business, '50.00');
    paidOnline($this->business, '30.00', ['requires_refund' => true]);
    Payment::factory()->for(Order::factory()->for($this->business))->create(['provider' => PaymentProvider::Moolre, 'amount' => '40.00']);
    paidOnline(Business::factory()->create(), '500.00');

    expect(app(BusinessPayoutBalance::class)->handle($this->business))->toBe([
        'gross' => '150.00',
        'commission' => '15.00',
        'requested' => '0.00',
        'available' => '135.00',
        'commission_percent' => 10.0,
    ]);
});

test('pending and paid requests reduce the balance, rejected ones do not', function (): void {
    paidOnline($this->business, '150.00');
    PayoutRequest::factory()->for($this->business)->pending()->create(['amount' => '35.00']);
    PayoutRequest::factory()->for($this->business)->paid()->create(['amount' => '10.00']);
    PayoutRequest::factory()->for($this->business)->rejected()->create(['amount' => '90.00']);

    expect(app(BusinessPayoutBalance::class)->handle($this->business))
        ->requested->toBe('45.00')
        ->available->toBe('90.00');
});

test('the owner requests a payout and it keeps the account it was made with', function (): void {
    paidOnline($this->business, '150.00');

    requestPayout($this->owner, '100.00')->assertSessionHasNoErrors()->assertRedirect(route('payouts.edit'));

    $request = PayoutRequest::query()->sole();

    expect($request->status)->toBe(PayoutRequestStatus::Pending)
        ->and($request->amount)->toBe('100.00')
        ->and($request->currency)->toBe('GHS')
        ->and($request->requested_by)->toBe($this->owner->id)
        ->and($request->provider_name)->toBe('MTN MoMo')
        ->and($request->account_number)->toBe('0241234567')
        ->and($request->getRawOriginal('account_number'))->not->toContain('0241234567');

    $this->business->forceFill(['payout_account_number' => '0209999999'])->save();

    expect($request->refresh()->account_number)->toBe('0241234567');
});

test('a payout request is refused when it cannot be paid', function (Closure $prepare, string $amount, string $message): void {
    paidOnline($this->business, '150.00');
    $prepare($this->business);

    requestPayout($this->owner, $amount)->assertSessionHasErrors(['amount' => $message]);

    expect(PayoutRequest::query()->where('status', PayoutRequestStatus::Pending)->count())->toBeLessThanOrEqual(1);
})->with([
    'more than the balance' => [fn () => null, '135.01', 'You can request at most GHS 135.00.'],
    'below the minimum' => [fn () => null, '0.50', 'The smallest payout is GHS 1.00.'],
    'another request waiting' => [fn (Business $business) => PayoutRequest::factory()->for($business)->pending()->create(['amount' => '5.00']), '10.00', 'You already have a payout request waiting.'],
    'no payout details' => [fn (Business $business) => $business->forceFill(['payout_account_number' => null])->save(), '10.00', 'Add your payout details first.'],
]);

test('a non-numeric amount is a validation error', function (): void {
    requestPayout($this->owner, 'lots')->assertSessionHasErrors('amount');

    expect(PayoutRequest::query()->exists())->toBeFalse();
});

test('members without payout permission cannot request payouts', function (): void {
    paidOnline($this->business, '150.00');
    $admin = User::factory()->create();
    $this->business->members()->attach($admin);
    setPermissionsTeamId($this->business->id);
    $admin->assignRole(Role::BUSINESS_ADMIN);
    setPermissionsTeamId(null);

    requestPayout($admin, '10.00')->assertForbidden();

    expect(PayoutRequest::query()->exists())->toBeFalse();
});

test('the payouts page shows the balance and recent requests with masked accounts', function (): void {
    paidOnline($this->business, '150.00');
    PayoutRequest::factory()->for($this->business)->paid()->create(['amount' => '20.00', 'account_number' => '0241234567', 'reference' => 'MOMO-1']);

    $this->actingAs($this->owner)->get(route('payouts.edit'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('balance.available', '115.00')
            ->where('payoutRequests.0.amount', '20.00')
            ->where('payoutRequests.0.status', 'paid')
            ->where('payoutRequests.0.account', 'MTN MoMo ••••••4567')
            ->where('payoutRequests.0.reference', 'MOMO-1'));
});

test('online payments held as order payouts are never in the requestable balance', function (): void {
    $payment = paidOnline($this->business, '100.00');
    App\Models\OrderPayout::factory()->for($payment)->create(['net' => '100.00']);
    paidOnline($this->business, '50.00');

    expect(app(BusinessPayoutBalance::class)->handle($this->business)['gross'])->toBe('50.00');
});
