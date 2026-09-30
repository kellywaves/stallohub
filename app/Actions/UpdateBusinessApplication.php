<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\InvalidApplicationTransition;
use App\Models\Business;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Saves a step of the merchant's application. The store link (slug) can only be chosen while the
 * application is still being edited, so a link already shared with customers never changes.
 */
final readonly class UpdateBusinessApplication
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(
        Business $business,
        array $attributes,
        ?string $slug = null,
        ?UploadedFile $logo = null,
        ?UploadedFile $cover = null,
        bool $removeLogo = false,
        bool $removeCover = false,
    ): Business
    {
        throw_unless(
            $business->status->isEditableApplication(),
            InvalidApplicationTransition::class,
            __('This application is with our team for review and cannot be changed right now.'),
        );

        return DB::transaction(function () use ($business, $attributes, $slug, $logo, $cover, $removeLogo, $removeCover): Business {
            $business->fill($attributes);

            if ($slug !== null) {
                $business->slug = $slug;
            }

            $business->save();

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
