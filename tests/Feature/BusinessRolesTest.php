<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
});

test('users and businesses are linked through memberships', function (): void {
    $business = Business::factory()->create();
    $user = User::factory()->create();

    $business->members()->attach($user);

    expect($user->businesses->pluck('id'))->toContain($business->id)
        ->and($business->members->pluck('id'))->toContain($user->id);
});

test('a role only applies inside the business it was assigned in', function (): void {
    [$salon, $spa] = Business::factory()->count(2)->create();
    $user = User::factory()->create();

    setPermissionsTeamId($salon->id);
    $user->assignRole(Role::BUSINESS_OWNER);

    expect($user->hasRole(Role::BUSINESS_OWNER))->toBeTrue();

    setPermissionsTeamId($spa->id);
    $user->unsetRelation('roles');

    expect($user->hasRole(Role::BUSINESS_OWNER))->toBeFalse();
});

test('super-admin can do everything in every business', function (): void {
    $user = User::factory()->create();
    setPermissionsTeamId(null);
    $user->assignRole(Role::SUPER_ADMIN);

    setPermissionsTeamId(Business::factory()->create()->id);
    $user->unsetRelation('roles');

    expect($user->can(Permission::defaultPermissions()['users'][0]))->toBeTrue()
        ->and($user->can('any-ability'))->toBeTrue();
});

test('a regular member is not treated as super-admin', function (): void {
    $business = Business::factory()->create();
    $user = User::factory()->create();

    setPermissionsTeamId($business->id);
    $user->assignRole(Role::STAFF);

    expect($user->isSuperAdmin())->toBeFalse()
        ->and($user->can('any-ability'))->toBeFalse();
});
