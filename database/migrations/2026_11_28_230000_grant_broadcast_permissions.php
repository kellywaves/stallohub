<?php

declare(strict_types=1);

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

/**
 * Gives existing owners and business admins the broadcast permissions, so Messages works without
 * running the RoleSeeder again. Staff do not get them.
 */
return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            Permission::findOrCreate('broadcasts:view', 'web'),
            Permission::findOrCreate('broadcasts:send', 'web'),
        ];

        Role::query()
            ->whereIn('name', [Role::BUSINESS_OWNER, Role::BUSINESS_ADMIN])
            ->where('guard_name', 'web')
            ->each(fn (Role $role) => $role->givePermissionTo($permissions));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', ['broadcasts:view', 'broadcasts:send'])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
