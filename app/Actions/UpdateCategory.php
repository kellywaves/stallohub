<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final readonly class UpdateCategory
{
    /**
     * A new image replaces the old one (the collection holds a single file); removeImage clears it.
     *
     * @param  array{name?: string, description?: string|null, status?: bool, sort_order?: int|null}  $attributes
     */
    public function handle(Category $category, array $attributes, ?UploadedFile $image = null, bool $removeImage = false): Category
    {
        return DB::transaction(function () use ($category, $attributes, $image, $removeImage): Category {
            $category->update($attributes);

            if ($image instanceof UploadedFile) {
                $category->addMedia($image)->toMediaCollection(Category::IMAGE_COLLECTION);
            } elseif ($removeImage) {
                $category->clearMediaCollection(Category::IMAGE_COLLECTION);
            }

            return $category;
        });
    }
}
