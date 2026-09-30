<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final readonly class UpdateBusiness
{
    /**
     * A new logo replaces the old one (the collection holds a single file); removeLogo clears it.
     * The slug is left alone so links already shared with customers keep working.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(Business $business, array $attributes, ?UploadedFile $logo = null, bool $removeLogo = false): Business
    {
        return DB::transaction(function () use ($business, $attributes, $logo, $removeLogo): Business {
            $business->update($attributes);

            if ($logo instanceof UploadedFile) {
                $business->addMedia($logo)->toMediaCollection(Business::LOGO_COLLECTION);
            } elseif ($removeLogo) {
                $business->clearMediaCollection(Business::LOGO_COLLECTION);
            }

            return $business;
        });
    }
}
