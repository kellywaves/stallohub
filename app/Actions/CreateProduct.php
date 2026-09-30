<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final readonly class CreateProduct
{
    public function __construct(private SyncProductVariations $syncVariations)
    {
        //
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $variations
     * @param  list<UploadedFile>  $images  The first becomes the cover.
     */
    public function handle(Business $business, array $attributes, array $variations, array $images = [], ?User $actingUser = null): Product
    {
        return DB::transaction(function () use ($business, $attributes, $variations, $images, $actingUser): Product {
            $product = $business->products()->create($attributes);

            $this->syncVariations->handle($product, $variations, $actingUser);

            foreach ($images as $image) {
                $product->addMedia($image)->toMediaCollection(Product::IMAGES_COLLECTION);
            }

            return $product;
        });
    }
}
