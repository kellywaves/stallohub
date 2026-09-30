<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    Storage::fake('public');

    $this->business = Business::factory()->create();
    $this->owner = memberWithRole($this->business, Role::BUSINESS_OWNER);
});

function memberWithRole(Business $business, string $role): User
{
    $user = User::factory()->create();
    $business->members()->attach($user);

    setPermissionsTeamId($business->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

test('members see only their business categories in display order', function (string $role): void {
    Category::factory()->for($this->business)->create(['name' => 'Shoes', 'sort_order' => 2]);
    Category::factory()->for($this->business)->create(['name' => 'Dresses', 'sort_order' => 1]);
    Category::factory()->create(['name' => 'Someone Else']);

    $member = $role === Role::BUSINESS_OWNER ? $this->owner : memberWithRole($this->business, $role);

    $this->actingAs($member)
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('categories/index')
            ->has('categories.data', 2)
            ->where('categories.data.0.name', 'Dresses')
            ->where('categories.data.1.name', 'Shoes'));
})->with([Role::BUSINESS_OWNER, Role::STAFF]);

test('an owner creates a category with an image', function (): void {
    $this->actingAs($this->owner)
        ->post(route('categories.store'), [
            'name' => 'Hot Drinks',
            'description' => 'Tea and coffee',
            'status' => '1',
            'sort_order' => '3',
            'image' => UploadedFile::fake()->image('drinks.jpg', 600, 400),
        ])
        ->assertRedirect(route('categories.index'));

    $category = Category::query()->sole();

    expect($category->business_id)->toBe($this->business->id)
        ->and($category->slug)->toBe('hot-drinks')
        ->and($category->status)->toBeTrue()
        ->and($category->sort_order)->toBe(3)
        ->and($category->imageUrl('thumb'))->toContain('thumb');
});

test('staff cannot create, update or delete categories', function (): void {
    $staff = memberWithRole($this->business, Role::STAFF);
    $category = Category::factory()->for($this->business)->create(['name' => 'Shoes']);

    $this->actingAs($staff)->post(route('categories.store'), ['name' => 'Bags'])->assertForbidden();
    $this->actingAs($staff)->put(route('categories.update', $category), ['name' => 'Boots'])->assertForbidden();
    $this->actingAs($staff)->delete(route('categories.destroy', $category))->assertForbidden();

    expect(Category::query()->pluck('name')->all())->toBe(['Shoes']);
});

test('a category name must be unique within the business only', function (): void {
    Category::factory()->for($this->business)->create(['name' => 'Drinks']);
    Category::factory()->create(['name' => 'Snacks']);

    $this->actingAs($this->owner)
        ->post(route('categories.store'), ['name' => 'Drinks'])
        ->assertSessionHasErrors('name');

    $this->actingAs($this->owner)
        ->post(route('categories.store'), ['name' => 'Snacks'])
        ->assertSessionHasNoErrors();
});

test('only jpeg, png and webp images up to 2 MB are accepted', function (UploadedFile $file): void {
    $this->actingAs($this->owner)
        ->post(route('categories.store'), ['name' => 'Drinks', 'image' => $file])
        ->assertSessionHasErrors('image');

    expect(Category::query()->exists())->toBeFalse();
})->with([
    'pdf' => fn (): UploadedFile => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf'),
    'svg' => fn (): UploadedFile => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
    'too large' => fn (): UploadedFile => UploadedFile::fake()->image('big.jpg')->size(3000),
]);

test('updating with a new image replaces the old one', function (): void {
    $category = Category::factory()->for($this->business)->create(['name' => 'Drinks']);
    $category->addMedia(UploadedFile::fake()->image('old.jpg'))->toMediaCollection(Category::IMAGE_COLLECTION);

    $this->actingAs($this->owner)
        ->put(route('categories.update', $category), [
            'name' => 'Cold Drinks',
            'image' => UploadedFile::fake()->image('new.jpg'),
        ])
        ->assertRedirect();

    $category->refresh();

    expect($category->name)->toBe('Cold Drinks')
        ->and($category->slug)->toBe('drinks')
        ->and($category->getMedia(Category::IMAGE_COLLECTION))->toHaveCount(1)
        ->and($category->imageUrl())->toContain('new');
});

test('an image can be removed without uploading a new one', function (): void {
    $category = Category::factory()->for($this->business)->create(['name' => 'Drinks']);
    $category->addMedia(UploadedFile::fake()->image('old.jpg'))->toMediaCollection(Category::IMAGE_COLLECTION);

    $this->actingAs($this->owner)
        ->put(route('categories.update', $category), ['name' => 'Drinks', 'remove_image' => '1'])
        ->assertRedirect();

    expect($category->refresh()->getMedia(Category::IMAGE_COLLECTION))->toBeEmpty();
});

test('an owner deletes a category', function (): void {
    $category = Category::factory()->for($this->business)->create();

    $this->actingAs($this->owner)->delete(route('categories.destroy', $category))->assertRedirect();

    $this->assertSoftDeleted($category);
});

test('another business category answers 404', function (): void {
    $foreign = Category::factory()->create(['name' => 'Theirs']);

    $this->actingAs($this->owner)->put(route('categories.update', $foreign), ['name' => 'Mine'])->assertNotFound();
    $this->actingAs($this->owner)->delete(route('categories.destroy', $foreign))->assertNotFound();

    expect($foreign->refresh()->name)->toBe('Theirs')
        ->and($foreign->trashed())->toBeFalse();
});
