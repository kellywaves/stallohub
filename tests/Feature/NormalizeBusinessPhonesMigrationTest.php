<?php

declare(strict_types=1);

use App\Models\Business;

test('the migration rewrites saved business phones in international format and leaves clashes alone', function (): void {
    $local = Business::factory()->create(['phone' => '053 459 7140']);
    $international = Business::factory()->create(['phone' => '+233241111111']);
    $clash = Business::factory()->create(['phone' => '0241111111']);
    $empty = Business::factory()->create(['phone' => null]);

    $migration = require database_path('migrations/2026_11_29_120000_normalize_business_phones.php');
    $migration->up();

    expect($local->refresh()->phone)->toBe('+233534597140')
        ->and($international->refresh()->phone)->toBe('+233241111111')
        ->and($clash->refresh()->phone)->toBe('0241111111')
        ->and($empty->refresh()->phone)->toBeNull();
});
