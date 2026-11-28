<?php

declare(strict_types=1);

use App\Enums\BusinessType;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    Storage::fake('public');

    $this->business = Business::factory()->create(['name' => 'Kofi Threads', 'email' => 'hello@kofithreads.com']);
    $this->owner = businessSettingsMember($this->business, Role::BUSINESS_OWNER);
});

function businessSettingsMember(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function businessDetailsPayload(array $overrides = []): array
{
    return [
        'name' => 'Kofi Threads & Co',
        'type' => BusinessType::Fashion->value,
        'description' => 'Tailored kente for every occasion.',
        'email' => 'hello@kofithreads.com',
        'phone' => '+233240000000',
        'address' => '4 Ring Road',
        'city' => 'Kumasi',
        'region' => 'Ashanti',
        'country' => 'GH',
        'latitude' => 6.6885,
        'longitude' => -1.6244,
        'mapbox_id' => 'ring-road-kumasi',
        'currency' => 'GHS',
        ...$overrides,
    ];
}

test('owners and business admins update the business they work in', function (string $role): void {
    $member = $role === Role::BUSINESS_OWNER ? $this->owner : businessSettingsMember($this->business, $role);
    $slug = $this->business->slug;

    $this->actingAs($member)
        ->put(route('business.update'), businessDetailsPayload())
        ->assertRedirect(route('business.edit'));

    $this->business->refresh();

    expect($this->business->name)->toBe('Kofi Threads & Co')
        ->and($this->business->city)->toBe('Kumasi')
        ->and($this->business->latitude)->toBe(6.6885)
        ->and($this->business->mapbox_id)->toBe('ring-road-kumasi')
        ->and($this->business->slug)->toBe($slug);
})->with([Role::BUSINESS_OWNER, Role::BUSINESS_ADMIN]);

test('staff cannot edit the business', function (): void {
    $staff = businessSettingsMember($this->business, Role::STAFF);

    $this->actingAs($staff)->get(route('business.edit'))->assertForbidden();
    $this->actingAs($staff)->put(route('business.update'), businessDetailsPayload())->assertForbidden();

    expect($this->business->refresh()->name)->toBe('Kofi Threads');
});

test('a logo can be uploaded and removed', function (): void {
    $this->actingAs($this->owner)
        ->put(route('business.update'), businessDetailsPayload(['logo' => UploadedFile::fake()->image('logo.png', 300, 300)]))
        ->assertSessionHasNoErrors();

    expect($this->business->refresh()->logoUrl())->not->toBe('');

    $this->actingAs($this->owner)
        ->put(route('business.update'), businessDetailsPayload(['remove_logo' => true]))
        ->assertSessionHasNoErrors();

    expect($this->business->refresh()->logoUrl())->toBe('');
});

test('a cover image can be uploaded, replaced and removed', function (): void {
    $this->actingAs($this->owner)
        ->put(route('business.update'), businessDetailsPayload(['cover' => UploadedFile::fake()->image('first.jpg', 1500, 500)]))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->owner)
        ->put(route('business.update'), businessDetailsPayload(['cover' => UploadedFile::fake()->image('second.jpg', 1500, 500)]))
        ->assertSessionHasNoErrors();

    expect($this->business->refresh()->getMedia(Business::COVER_COLLECTION))->toHaveCount(1)
        ->and($this->business->coverUrl())->toContain('second.jpg');

    $this->actingAs($this->owner)
        ->put(route('business.update'), businessDetailsPayload(['remove_cover' => true]))
        ->assertSessionHasNoErrors();

    expect($this->business->refresh()->coverUrl())->toBe('');
});

test('business details are validated', function (array $overrides, string $field): void {
    Business::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($this->owner)
        ->put(route('business.update'), businessDetailsPayload($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'email taken by another business' => [['email' => 'taken@example.com'], 'email'],
    'address not picked from Mapbox' => [['mapbox_id' => null], 'mapbox_id'],
    'svg logo' => [['logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')], 'logo'],
    'cover over 4 MB' => [['cover' => UploadedFile::fake()->image('cover.jpg')->size(5000)], 'cover'],
]);

test('the settings page shows the current business', function (): void {
    $this->actingAs($this->owner)
        ->get(route('business.edit'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('settings/business')
            ->where('business.id', $this->business->id)
            ->has('businessTypes', count(BusinessType::cases())));
});

test('super-admins edit any business from the admin area, members cannot', function (): void {
    $admin = User::factory()->create();
    setPermissionsTeamId(null);
    $admin->assignRole(Role::SUPER_ADMIN);

    $this->actingAs($this->owner)->get(route('admin.businesses.edit', $this->business))->assertForbidden();
    $this->actingAs($this->owner)->put(route('admin.businesses.update', $this->business), businessDetailsPayload())->assertForbidden();

    $this->actingAs($admin)->get(route('admin.businesses.edit', $this->business))
        ->assertInertia(fn (Assert $page): Assert => $page->component('admin/businesses/edit'));

    $this->actingAs($admin)
        ->put(route('admin.businesses.update', $this->business), businessDetailsPayload())
        ->assertRedirect(route('admin.businesses.show', $this->business));

    expect($this->business->refresh()->name)->toBe('Kofi Threads & Co');
});

test('a local business phone is saved in international format', function (): void {
    $this->actingAs($this->owner)
        ->put(route('business.update'), businessDetailsPayload(['phone' => '053 459 7140']))
        ->assertSessionHasNoErrors();

    expect($this->business->refresh()->phone)->toBe('+233534597140');
});
