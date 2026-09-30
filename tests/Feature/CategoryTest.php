<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('the same slug can be used by different businesses', function (): void {
    Category::factory()->create(['name' => 'Drinks']);

    $category = Category::factory()->create(['name' => 'Drinks']);

    expect($category->slug)->toBe('drinks');
});

test('slug is unique within a business including trashed categories', function (): void {
    $business = Business::factory()->create();
    Category::factory()->for($business)->create(['name' => 'Drinks'])->delete();

    $category = Category::factory()->for($business)->create(['name' => 'Drinks']);

    expect($category->slug)->toBe('drinks-1');
});

test('uploading a new image replaces the previous one', function (): void {
    Storage::fake('public');
    $category = Category::factory()->create();

    $category->addMedia(UploadedFile::fake()->image('first.jpg'))->toMediaCollection(Category::IMAGE_COLLECTION);
    $category->addMedia(UploadedFile::fake()->image('second.jpg'))->toMediaCollection(Category::IMAGE_COLLECTION);

    expect($category->refresh()->getMedia(Category::IMAGE_COLLECTION))->toHaveCount(1)
        ->and($category->imageUrl('thumb'))->toContain('second');
});
