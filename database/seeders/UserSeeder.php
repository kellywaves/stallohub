<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

final class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $email = config('app.super_admin.email');

        $user = User::query()->firstOrCreate(['phone' => config('app.super_admin.phone')], [
            'name' => config('app.super_admin.name'),
            'email' => filled($email) ? $email : null,
            'password' => config('app.super_admin.password'),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        $user->assignRole(Role::SUPER_ADMIN);
    }
}
