<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

final class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $email = config('app.super_admin.email');

        $user = User::query()->firstOrNew(['phone' => config('app.super_admin.phone')], [
            'name' => config('app.super_admin.name'),
            'email' => filled($email) ? $email : null,
            'password' => config('app.super_admin.password'),
            'email_verified_at' => filled($email) ? now() : null,
            'phone_verified_at' => now(),
        ]);

        setPermissionsTeamId(null);

        if ($user->exists && ! $user->hasRole(Role::SUPER_ADMIN)) {
            throw new RuntimeException('An account that is not a super admin already uses SUPER_ADMIN_PHONE. Set a different number.');
        }

        $user->save();
        $user->assignRole(Role::SUPER_ADMIN);
    }
}
