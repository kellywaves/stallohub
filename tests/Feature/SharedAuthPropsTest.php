<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
});

test('a super-admin outside any business is not offered business pages', function (): void {
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    $businessPermissions = collect(Permission::businessPermissions())->flatten()->all();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('auth.is_super_admin', true)
            ->where('auth.current_business', null)
            ->where('auth.permissions', fn ($permissions): bool => collect($permissions)->intersect($businessPermissions)->isEmpty()
                && collect($permissions)->contains('users:view')));
});

test('a super-admin can still open the platform pages', function (): void {
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    $this->actingAs($admin)->get(route('users.index'))->assertOk();
    $this->actingAs($admin)->get(route('roles.index'))->assertOk();
});

test('a business member gets their current business and its permissions', function (): void {
    $business = Business::factory()->create(['name' => 'Qwamtech GH', 'currency' => 'GHS']);
    $owner = User::factory()->create();
    $business->members()->attach($owner);
    setPermissionsTeamId($business->id);
    $owner->assignRole(Role::BUSINESS_OWNER);
    setPermissionsTeamId(null);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('auth.current_business', ['id' => $business->id, 'name' => 'Qwamtech GH', 'currency' => 'GHS', 'review_note' => null, 'status' => 'active', 'status_label' => 'Active'])
            ->where('auth.permissions', fn ($permissions): bool => collect($permissions)->contains('members:view')
                && collect($permissions)->contains('categories:view')
                && ! collect($permissions)->contains('users:view')));
});
