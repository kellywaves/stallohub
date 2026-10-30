<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
});

test('the users list shows roles a user holds inside businesses', function (): void {
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    $owner = User::factory()->create(['name' => 'Azalia Boyer']);
    $business = Business::factory()->create(['name' => 'Qwamtech GH']);
    $business->members()->attach($owner);
    setPermissionsTeamId($business->id);
    $owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);

    $this->actingAs($admin)
        ->get(route('users.index', ['search' => 'Azalia']))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('users/index')
            ->where('users.data.0.roles', [])
            ->where('users.data.0.business_roles', [
                ['role' => Role::BUSINESS_OWNER, 'business' => 'Qwamtech GH'],
            ]));
});

test('admins can update a user and clear their email', function (): void {
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);
    $user = User::factory()->create();

    $this->actingAs($admin)->put(route('users.update', $user), [
        'name' => 'Ama Mensah',
        'phone' => '0241234567',
        'email' => '',
    ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    expect($user->refresh())
        ->name->toBe('Ama Mensah')
        ->phone->toBe('+233241234567')
        ->email->toBeNull();
});
