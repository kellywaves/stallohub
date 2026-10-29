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

        $user = User::query()->firstOrCreate(['email' => $email], [
            'name' => config('app.super_admin.name'),
            'phone' => '+233200000000',
            'password' => config('app.super_admin.password'),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        $user->assignRole(Role::SUPER_ADMIN);
    }
}
