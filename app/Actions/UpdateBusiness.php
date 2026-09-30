<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final readonly class UpdateBusiness
{
    /**
     * A new logo or cover replaces the old one (each collection holds a single file); the remove
     * flags clear them. The slug is left alone so links already shared with customers keep working.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(
        Business $business,
        array $attributes,
        ?UploadedFile $logo = null,
        bool $removeLogo = false,
        ?UploadedFile $cover = null,
        bool $removeCover = false,
    ): Business {
        return DB::transaction(function () use ($business, $attributes, $logo, $removeLogo, $cover, $removeCover): Business {
            $business->update($attributes);

            self::replaceImage($business, Business::LOGO_COLLECTION, $logo, $removeLogo);
            self::replaceImage($business, Business::COVER_COLLECTION, $cover, $removeCover);

            return $business;
        });
    }

    private static function replaceImage(Business $business, string $collection, ?UploadedFile $file, bool $remove): void
    {
        if ($file instanceof UploadedFile) {
            $business->addMedia($file)->toMediaCollection($collection);
        } elseif ($remove) {
            $business->clearMediaCollection($collection);
        }
    }
}
