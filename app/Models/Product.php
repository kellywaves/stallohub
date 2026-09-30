<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * Stock, SKUs and variation prices live on variations. A product without options has a single variation.
 *
 * @property string $id
 * @property string $business_id
 * @property string $category_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $price
 * @property string|null $compare_at_price
 * @property string|null $cost_price
 * @property bool $has_variations
 * @property bool $track_stock
 * @property bool $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Business $business
 * @property-read Category $category
 * @property-read Collection<int, ProductVariation> $variations
 * @property-read Collection<int, InventoryTransaction> $inventoryTransactions
 *
 * @method static ProductFactory factory($count = null, $state = [])
 */
#[Fillable(['business_id', 'category_id', 'name', 'description', 'price', 'compare_at_price', 'cost_price', 'has_variations', 'track_stock', 'status'])]
final class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use HasSlug;
    use HasUuids;
    use InteractsWithMedia;
    use SoftDeletes;

    public const string IMAGES_COLLECTION = 'images';

    public const int MAX_IMAGES = 5;

    public const string DEFAULT_VARIATION_NAME = 'Default';

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->extraScope(fn (Builder $query): Builder => $query->where('business_id', $this->business_id))
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ProductVariation, $this>
     */
    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class)->orderBy('created_at');
    }

    /**
     * @return HasMany<InventoryTransaction, $this>
     */
    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::IMAGES_COLLECTION)
            ->onlyKeepLatest(self::MAX_IMAGES)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections(self::IMAGES_COLLECTION)
            ->fit(Fit::Crop, 400, 400)
            ->nonQueued();
    }

    /**
     * The first image in the gallery is the product's cover.
     */
    public function coverUrl(string $conversion = ''): ?string
    {
        return $this->getFirstMediaUrl(self::IMAGES_COLLECTION, $conversion) ?: null;
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'has_variations' => 'boolean',
            'track_stock' => 'boolean',
            'status' => 'boolean',
        ];
    }
}
