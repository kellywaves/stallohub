<?php

declare(strict_types=1);

use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RoleSeeder;
use Spatie\Permission\PermissionRegistrar;

test('the migration gives existing owner and admin roles the broadcast permissions', function (): void {
    $this->seed(RoleSeeder::class);
    Permission::query()->whereIn('name', ['broadcasts:view', 'broadcasts:send'])->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $migration = require database_path('migrations/2026_11_28_230000_grant_broadcast_permissions.php');
    $migration->up();

    $role = fn (string $name): Role => Role::query()->where('name', $name)->firstOrFail();

    expect($role(Role::BUSINESS_OWNER)->hasPermissionTo('broadcasts:send'))->toBeTrue()
        ->and($role(Role::BUSINESS_ADMIN)->hasPermissionTo('broadcasts:view'))->toBeTrue()
        ->and($role(Role::STAFF)->permissions->pluck('name'))->not->toContain('broadcasts:view')
        ->and(Permission::query()->whereIn('name', ['broadcasts:view', 'broadcasts:send'])->count())->toBe(2);
});
