<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final readonly class CreateCategory
{
    /**
     * @param  array{name: string, description?: string|null, status?: bool, sort_order?: int|null}  $attributes
     */
    public function handle(Business $business, array $attributes, ?UploadedFile $image = null): Category
    {
        return DB::transaction(function () use ($business, $attributes, $image): Category {
            $category = $business->categories()->create($attributes);

            if ($image instanceof UploadedFile) {
                $category->addMedia($image)->toMediaCollection(Category::IMAGE_COLLECTION);
            }

            return $category;
        });
    }
}
