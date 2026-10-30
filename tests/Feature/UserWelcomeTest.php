<?php

declare(strict_types=1);

use App\Models\Role;
use App\Models\User;
use App\Notifications\UserWelcomeNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
});

test('admins can create a user with only a name and phone', function (): void {
    Notification::fake();
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Ama Mensah',
        'phone' => '024 123 4567',
    ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    $user = User::query()->where('phone', '+233241234567')->sole();

    expect($user->password)->toBeNull()
        ->and($user->email)->toBeNull()
        ->and($user->phone_verified_at)->toBeNull();

    Notification::assertSentTo($user, function (UserWelcomeNotification $notification) use ($user): bool {
        $text = $notification->toSms($user)->content;

        return $notification->via($user) === ['sms']
            && $text === "You've been added to StalloHub. Log in with your phone number at ".route('login').". We'll text you a code.";
    });
});

test('the welcome mail never contains a password', function (): void {
    $user = User::factory()->create(['name' => 'Ama Mensah', 'email' => 'ama@example.com']);
    $notification = new UserWelcomeNotification;

    $mail = (string) $notification->toMail($user)->render();

    expect($notification->via($user))->toBe(['sms', 'mail'])
        ->and($mail)
        ->toContain('Hi Ama Mensah,')
        ->toContain('href="'.route('login').'"')
        ->not->toContain('Password');
});
