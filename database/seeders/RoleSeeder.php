<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

final class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()->make(PermissionRegistrar::class)->forgetCachedPermissions();

        /** @var list<string> $permissionNames */
        $permissionNames = collect(Permission::defaultPermissions())
            ->flatten()
            ->values()
            ->all();

        foreach ($permissionNames as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Create all roles
        foreach ([
            Role::BUSINESS_OWNER,
            Role::BUSINESS_ADMIN,
            Role::STAFF,
        ] as $role) {
            Role::findOrCreate($role, 'web');
        }

        // Super admin gets every permission
        Role::findOrCreate(Role::SUPER_ADMIN, 'web')
            ->syncPermissions($permissionNames);
    }
}
