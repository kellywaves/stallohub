<?php

declare(strict_types=1);

use App\Actions\SpendSmsCredits;
use App\Enums\SmsCreditReason;
use App\Exceptions\NotEnoughSmsCredits;
use App\Models\Business;
use App\Models\Role;
use App\Models\SmsCreditTransaction;
use App\Models\User;
use App\Notifications\SmsCreditsAdded;
use Database\Seeders\RoleSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    Notification::fake();

    $this->admin = User::factory()->create();
    setPermissionsTeamId(null);
    $this->admin->assignRole(Role::SUPER_ADMIN);

    $this->business = Business::factory()->create(['phone' => '+233241234567']);
});

test('an admin top-up adds credits, records the ledger row and texts the business', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.businesses.sms-credits.store', $this->business), ['credits' => 500, 'amount_paid' => '25.00', 'reference' => 'MM123'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $transaction = SmsCreditTransaction::query()->sole();

    expect($this->business->refresh()->sms_credits)->toBe(500)
        ->and($transaction->reason)->toBe(SmsCreditReason::TopUp)
        ->and($transaction->credits)->toBe(500)
        ->and($transaction->balance_after)->toBe(500)
        ->and($transaction->amount_paid)->toBe('25.00')
        ->and($transaction->reference)->toBe('MM123')
        ->and($transaction->created_by)->toBe($this->admin->id);

    Notification::assertSentTo(
        new AnonymousNotifiable,
        SmsCreditsAdded::class,
        fn (SmsCreditsAdded $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['sms'] === '+233241234567'
            && str_contains($notification->toSms($notifiable)->content, '500 SMS credits added. Balance: 500.'),
    );
});

test('spending more credits than the balance throws and changes nothing', function (): void {
    $this->business->forceFill(['sms_credits' => 10])->save();

    expect(fn () => app(SpendSmsCredits::class)->handle($this->business, 11, (string) Str::uuid()))->toThrow(NotEnoughSmsCredits::class);

    expect($this->business->refresh()->sms_credits)->toBe(10)
        ->and(SmsCreditTransaction::query()->exists())->toBeFalse();
});

test('spending credits lowers the balance and records the broadcast', function (): void {
    $this->business->forceFill(['sms_credits' => 10])->save();
    $broadcastId = (string) Str::uuid();

    app(SpendSmsCredits::class)->handle($this->business, 4, $broadcastId);

    $transaction = SmsCreditTransaction::query()->sole();

    expect($this->business->refresh()->sms_credits)->toBe(6)
        ->and($transaction->credits)->toBe(-4)
        ->and($transaction->balance_after)->toBe(6)
        ->and($transaction->reason)->toBe(SmsCreditReason::BroadcastSpend)
        ->and($transaction->broadcast_id)->toBe($broadcastId);
});

test('a business owner cannot record a top-up', function (): void {
    $owner = User::factory()->create();
    $this->business->members()->attach($owner);
    setPermissionsTeamId($this->business->id);
    $owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);

    $this->actingAs($owner)
        ->post(route('admin.businesses.sms-credits.store', $this->business), ['credits' => 500, 'amount_paid' => '25.00'])
        ->assertForbidden();

    expect($this->business->refresh()->sms_credits)->toBe(0);
});

test('a top-up needs a whole number of credits', function (): void {
    $this->actingAs($this->admin)
        ->post(route('admin.businesses.sms-credits.store', $this->business), ['credits' => 0, 'amount_paid' => '25.00'])
        ->assertSessionHasErrors(['credits' => 'The credits field must be at least 1.']);

    expect(SmsCreditTransaction::query()->exists())->toBeFalse();
});

test('the admin business page shows the sms credit balance and recent changes', function (): void {
    config(['services.sms.credit_price' => '0.05']);
    app(App\Actions\AddSmsCredits::class)->handle($this->business, 200, SmsCreditReason::TopUp, $this->admin, ['amount_paid' => '10.00', 'reference' => 'MM9']);

    $this->actingAs($this->admin)->get(route('admin.businesses.show', $this->business))
        ->assertInertia(fn (Inertia\Testing\AssertableInertia $page) => $page
            ->where('smsCredits.balance', 200)
            ->where('smsCredits.credit_price', '0.05')
            ->where('smsCredits.transactions.0.credits', 200)
            ->where('smsCredits.transactions.0.reason', 'Top-up')
            ->where('smsCredits.transactions.0.reference', 'MM9')
            ->where('smsCredits.transactions.0.creator', $this->admin->name));
});
