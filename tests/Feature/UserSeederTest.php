<?php

declare(strict_types=1);

use App\Models\Role;
use App\Models\User;
use Database\Seeders\UserSeeder;

test('the seeder creates the super admin', function (): void {
    config(['app.super_admin.phone' => '+233200000000', 'app.super_admin.email' => '']);

    $this->seed(UserSeeder::class);

    setPermissionsTeamId(null);
    $admin = User::query()->where('phone', '+233200000000')->sole();

    expect($admin->email)->toBeNull()
        ->and($admin->hasRole(Role::SUPER_ADMIN))->toBeTrue();
});

test('the seeder never promotes an existing account that holds the super admin phone', function (): void {
    config(['app.super_admin.phone' => '+233200000000']);
    $squatter = User::factory()->create(['phone' => '+233200000000']);

    expect(fn () => $this->seed(UserSeeder::class))->toThrow(RuntimeException::class);

    setPermissionsTeamId(null);
    expect($squatter->refresh()->hasRole(Role::SUPER_ADMIN))->toBeFalse();
});

test('re-running the seeder keeps the existing super admin', function (): void {
    config(['app.super_admin.phone' => '+233200000000']);

    $this->seed(UserSeeder::class);
    $this->seed(UserSeeder::class);

    expect(User::query()->where('phone', '+233200000000')->count())->toBe(1);
});

test('the seeder stores a local super admin phone in international form', function (): void {
    config(['app.super_admin.phone' => '0240294902']);

    $this->seed(UserSeeder::class);

    expect(User::query()->where('phone', '+233240294902')->exists())->toBeTrue();
});
