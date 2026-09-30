<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final readonly class UpdateProduct
{
    public function __construct(private SyncProductVariations $syncVariations)
    {
        //
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $variations
     * @param  list<UploadedFile>  $newImages
     * @param  list<string>  $removedImageIds
     */
    public function handle(
        Product $product,
        array $attributes,
        array $variations,
        array $newImages = [],
        array $removedImageIds = [],
        ?string $coverImageId = null,
        ?User $actingUser = null,
    ): Product {
        return DB::transaction(function () use ($product, $attributes, $variations, $newImages, $removedImageIds, $coverImageId, $actingUser): Product {
            $product->update($attributes);

            $this->syncVariations->handle($product, $variations, $actingUser);

            $product->getMedia(Product::IMAGES_COLLECTION)
                ->whereIn('uuid', $removedImageIds)
                ->each(fn (Media $media) => $media->delete());

            foreach ($newImages as $image) {
                $product->addMedia($image)->toMediaCollection(Product::IMAGES_COLLECTION);
            }

            if ($coverImageId !== null) {
                $this->moveToFront($product, $coverImageId);
            }

            return $product;
        });
    }

    /**
     * The first image in the gallery is the cover, so choosing a cover reorders the gallery.
     */
    private function moveToFront(Product $product, string $coverImageId): void
    {
        $ids = $product->refresh()->getMedia(Product::IMAGES_COLLECTION)->pluck('id', 'uuid');

        if (! $ids->has($coverImageId)) {
            return;
        }

        Media::setNewOrder([$ids[$coverImageId], ...$ids->except($coverImageId)->values()->all()]);
    }
}
