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

        foreach (Role::businessRolePermissions() as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        // Super-admin already passes every check through Gate::before. It only holds the platform
        // permissions so shared permissions (and the sidebar) never advertise business pages to it.
        Role::findOrCreate(Role::SUPER_ADMIN, 'web')
            ->syncPermissions(collect(Permission::platformPermissions())->flatten()->all());
    }
}
