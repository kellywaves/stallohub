<?php

declare(strict_types=1);

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use App\Notifications\StorePausedForOverdueFee;
use App\Notifications\SubscriptionFeeOverdue;
use App\Notifications\SubscriptionPaymentReceived;
use Database\Seeders\RoleSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    Notification::fake();
    $this->travelTo('2026-11-20 09:00:00');

    $this->admin = User::factory()->create();
    setPermissionsTeamId(null);
    $this->admin->assignRole(Role::SUPER_ADMIN);

    $this->business = Business::factory()->create([
        'name' => 'Ama Styles',
        'phone' => '+233241234567',
        'currency' => 'GHS',
        'status' => BusinessStatus::Active,
        'subscription_paid_until' => '2026-11-01',
    ]);
});

function recordFee(array $overrides = []): Illuminate\Testing\TestResponse
{
    return test()->actingAs(test()->admin)->post(route('admin.businesses.subscription-payments.store', test()->business), [
        'amount' => '150',
        'months' => 1,
        'method' => 'mobile_money',
        'reference' => '48291034',
        'paid_on' => '2026-11-20',
        ...$overrides,
    ]);
}

test('a store is due from the day it goes live', function (): void {
    $business = Business::factory()->create(['status' => BusinessStatus::UnderReview]);

    expect($business->subscription_paid_until)->toBeNull();

    $business->update(['status' => BusinessStatus::Active]);

    expect($business->refresh()->subscription_paid_until->toDateString())->toBe('2026-11-20');
});

test('recording a payment extends the paid-until date and texts a receipt', function (): void {
    recordFee(['months' => 2])->assertRedirect()->assertSessionHasNoErrors();

    $payment = $this->business->subscriptionPayments()->sole();

    expect($payment->covers_from->toDateString())->toBe('2026-11-01')
        ->and($payment->covers_until->toDateString())->toBe('2027-01-01')
        ->and($payment->recorded_by)->toBe($this->admin->id)
        ->and($this->business->refresh()->subscription_paid_until->toDateString())->toBe('2027-01-01');

    Notification::assertSentTo(
        new AnonymousNotifiable,
        SubscriptionPaymentReceived::class,
        function (SubscriptionPaymentReceived $notification, array $channels, AnonymousNotifiable $notifiable) use ($payment): bool {
            $text = $notification->toSms($notifiable)->content;

            return $notifiable->routes['sms'] === '+233241234567'
                && str_contains($text, $payment->receiptNumber())
                && str_contains($text, 'GHS 150.00')
                && str_contains($text, '2 months')
                && str_contains($text, 'Paid until 1 Jan 2027')
                && mb_strlen($text) <= 160;
        },
    );
});

test('a payment brings a paused store back', function (): void {
    $this->business->update(['status' => BusinessStatus::Paused, 'subscription_paid_until' => '2026-10-01']);

    recordFee(['months' => 2]);

    expect($this->business->refresh()->status)->toBe(BusinessStatus::Active);
});

test('a payment that leaves the fee still overdue keeps the store paused', function (): void {
    $this->business->update(['status' => BusinessStatus::Paused, 'subscription_paid_until' => '2026-08-01']);

    recordFee();

    expect($this->business->refresh()->status)->toBe(BusinessStatus::Paused)
        ->and($this->business->subscription_paid_until->toDateString())->toBe('2026-09-01');
});

test('a transaction ID is required unless paid in cash', function (): void {
    recordFee(['reference' => null])->assertSessionHasErrors('reference');
    recordFee(['reference' => null, 'method' => 'cash'])->assertSessionHasNoErrors();
});

test('a fee paid during review starts counting the day the store goes live', function (): void {
    $this->business->update(['status' => BusinessStatus::UnderReview, 'subscription_paid_until' => null]);

    recordFee(['months' => 2])->assertSessionHasNoErrors();

    $payment = $this->business->subscriptionPayments()->sole();
    expect($payment->covers_from)->toBeNull();

    Notification::assertSentTo(new AnonymousNotifiable, SubscriptionPaymentReceived::class, fn (SubscriptionPaymentReceived $notification, array $channels, AnonymousNotifiable $notifiable): bool => str_contains($notification->toSms($notifiable)->content, 'Starts when your store goes live.'));

    $this->travelTo('2026-11-25 10:00:00');
    $this->business->refresh()->update(['status' => BusinessStatus::Active]);

    expect($payment->refresh()->covers_from->toDateString())->toBe('2026-11-25')
        ->and($payment->covers_until->toDateString())->toBe('2027-01-25')
        ->and($this->business->refresh()->subscription_paid_until->toDateString())->toBe('2027-01-25');
});

test('a rejected business cannot be charged', function (): void {
    $this->business->update(['status' => BusinessStatus::Rejected, 'subscription_paid_until' => null]);

    recordFee()->assertSessionHasErrors('amount');

    expect($this->business->subscriptionPayments()->count())->toBe(0);
});

test('the payment instructions name the fee, the account and the shop', function (): void {
    expect($this->business->subscriptionPaymentInstructions())
        ->toBe('GHS 50 by mobile money to 0592348450 (Osei Junior Kyeremeh), reference: Ama Styles');
});

test('only super-admins can record payments', function (): void {
    $owner = User::factory()->create();
    $this->business->members()->attach($owner);
    setPermissionsTeamId($this->business->id);
    $owner->assignRole(Role::BUSINESS_OWNER);

    $this->actingAs($owner)->post(route('admin.businesses.subscription-payments.store', $this->business), [
        'amount' => '150', 'months' => 1, 'method' => 'cash', 'paid_on' => '2026-11-20',
    ])->assertForbidden();
});

test('the admin page shows the subscription and its payments', function (): void {
    recordFee();

    $this->actingAs($this->admin)->get(route('admin.businesses.show', $this->business))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('subscription.paid_until', '2026-12-01')
            ->where('subscription.is_overdue', false)
            ->has('subscription.payments', 1));
});

test('overdue stores are warned, then paused after the grace period', function (): void {
    $warned = Business::factory()->create(['status' => BusinessStatus::Active, 'subscription_paid_until' => '2026-11-09']);
    $overdue = Business::factory()->create(['status' => BusinessStatus::Active, 'subscription_paid_until' => '2026-11-05']);
    $lastDay = Business::factory()->create(['status' => BusinessStatus::Active, 'subscription_paid_until' => '2026-11-06']);

    $this->artisan('subscriptions:pause-overdue')->assertSuccessful();

    expect($overdue->refresh()->status)->toBe(BusinessStatus::Paused)
        ->and($this->business->refresh()->status)->toBe(BusinessStatus::Paused)
        ->and($lastDay->refresh()->status)->toBe(BusinessStatus::Active)
        ->and($warned->refresh()->status)->toBe(BusinessStatus::Active);

    Notification::assertSentTimes(StorePausedForOverdueFee::class, 2);
    Notification::assertSentTimes(SubscriptionFeeOverdue::class, 1);

    $this->get(route('storefront.show', $overdue))->assertNotFound();
});

test('the owner sees a notice on the dashboard while the store is paused', function (): void {
    $owner = User::factory()->create();
    $this->business->members()->attach($owner);
    setPermissionsTeamId($this->business->id);
    $owner->assignRole(Role::BUSINESS_OWNER);
    $this->business->update(['status' => BusinessStatus::Paused]);

    $this->actingAs($owner)->withSession(['current_business_id' => $this->business->id])->get(route('dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('subscriptionNotice.is_paused', true)
            ->where('subscriptionNotice.due_on', '2026-11-01'));
});
