<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ProductVariationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * stock_quantity is a running total of this variation's inventory transactions and is only
 * changed through RecordInventoryTransaction, never written directly.
 *
 * @property string $id
 * @property string $product_id
 * @property string $name
 * @property string|null $sku
 * @property string|null $price
 * @property string|null $cost_price
 * @property int $stock_quantity
 * @property bool $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Product $product
 * @property-read Collection<int, InventoryTransaction> $inventoryTransactions
 *
 * @method static ProductVariationFactory factory($count = null, $state = [])
 */
#[Fillable(['product_id', 'name', 'sku', 'price', 'cost_price', 'status'])]
final class ProductVariation extends Model
{
    /** @use HasFactory<ProductVariationFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /**
     * @return HasMany<InventoryTransaction, $this>
     */
    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    /**
     * A variation without its own price sells at the product's price.
     */
    public function effectivePrice(): string
    {
        return $this->price ?? $this->product->price;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'status' => 'boolean',
        ];
    }
}
