<?php

declare(strict_types=1);

use App\Models\Business;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('slug is generated from the name', function (): void {
    $business = Business::factory()->create(['name' => 'Kelly Hair Studio']);

    expect($business->slug)->toBe('kelly-hair-studio');
});

test('slug is unique across businesses including trashed ones', function (): void {
    Business::factory()->create(['name' => 'Kelly Hair Studio'])->delete();

    $business = Business::factory()->create(['name' => 'Kelly Hair Studio']);

    expect($business->slug)->toBe('kelly-hair-studio-1');
});

test('slug does not change when the name is updated', function (): void {
    $business = Business::factory()->create(['name' => 'Kelly Hair Studio']);

    $business->update(['name' => 'Kelly Beauty Lounge']);

    expect($business->refresh()->slug)->toBe('kelly-hair-studio');
});

test('uploading a new logo replaces the previous one', function (): void {
    Storage::fake('public');
    $business = Business::factory()->create();

    $business->addMedia(UploadedFile::fake()->image('first.png'))->toMediaCollection(Business::LOGO_COLLECTION);
    $business->addMedia(UploadedFile::fake()->image('second.png'))->toMediaCollection(Business::LOGO_COLLECTION);

    expect($business->refresh()->getMedia(Business::LOGO_COLLECTION))->toHaveCount(1)
        ->and($business->logoUrl())->toContain('second.png')
        ->and($business->logoUrl('thumb'))->toContain('second-thumb');
});
