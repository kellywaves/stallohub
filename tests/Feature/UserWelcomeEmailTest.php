<?php

declare(strict_types=1);

use App\Models\Role;
use App\Models\User;
use App\Notifications\UserWelcomeNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
});

test('a user created from the users list is sent a welcome email', function (): void {
    Notification::fake();
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Ama Mensah',
        'email' => 'ama@example.com',
        'phone' => '+233241234567',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('users.index'));

    Notification::assertSentTo(
        User::query()->where('email', 'ama@example.com')->sole(),
        fn (UserWelcomeNotification $notification): bool => $notification->password === 'password123',
    );
});

test('the welcome email gives the user their sign-in details', function (): void {
    $user = User::factory()->create(['name' => 'Ama Mensah', 'email' => 'ama@example.com']);

    $mail = (new UserWelcomeNotification('password123'))->toMail($user);

    expect($mail->subject)->toBe('Welcome to '.config('app.name'))
        ->and((string) $mail->render())
        ->toContain('Hi Ama Mensah,')
        ->toContain('ama@example.com')
        ->toContain('password123')
        ->toContain('href="'.route('login').'"')
        ->toContain('href="'.route('security.edit').'"');
});

test('the queued welcome email is encrypted because it holds the password', function (): void {
    expect(new UserWelcomeNotification('password123'))->toBeInstanceOf(ShouldBeEncrypted::class);
});
