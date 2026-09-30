<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * A quick way to put products in a new store during onboarding: just a name, price and photo.
 * Products land in a "General" category the merchant can rename or reorganise later.
 */
final readonly class AddFirstProduct
{
    public const string DEFAULT_CATEGORY = 'General';

    public function __construct(
        private CreateProduct $createProduct,
        private CreateCategory $createCategory,
    ) {
        //
    }

    /**
     * @param  array{name: string, price: string, description?: string|null}  $details
     */
    public function handle(Business $business, array $details, ?UploadedFile $image = null, ?User $actingUser = null): Product
    {
        $category = $business->categories()->where('name', self::DEFAULT_CATEGORY)->first()
            ?? $this->createCategory->handle($business, ['name' => self::DEFAULT_CATEGORY]);

        return $this->createProduct->handle(
            $business,
            [
                'category_id' => $category->id,
                'name' => $details['name'],
                'description' => $details['description'] ?? null,
                'price' => $details['price'],
                'has_variations' => false,
                'track_stock' => false,
                'status' => true,
            ],
            [['name' => Product::DEFAULT_VARIATION_NAME, 'status' => true]],
            $image instanceof UploadedFile ? [$image] : [],
            $actingUser,
        );
    }
}
