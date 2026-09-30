<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InventoryTransactionType;
use Carbon\CarbonImmutable;
use Database\Factories\InventoryTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * An append-only stock ledger entry. quantity is signed: positive adds stock, negative removes it.
 *
 * @property string $id
 * @property string $business_id
 * @property string $product_id
 * @property string $product_variation_id
 * @property InventoryTransactionType $type
 * @property int $quantity
 * @property string|null $reference_type
 * @property string|null $reference_id
 * @property string|null $notes
 * @property string|null $created_by
 * @property CarbonImmutable $created_at
 * @property-read Business $business
 * @property-read Product $product
 * @property-read ProductVariation $variation
 * @property-read Model|null $reference
 * @property-read User|null $creator
 *
 * @method static InventoryTransactionFactory factory($count = null, $state = [])
 */
#[Fillable(['business_id', 'product_id', 'product_variation_id', 'type', 'quantity', 'reference_type', 'reference_id', 'notes', 'created_by'])]
final class InventoryTransaction extends Model
{
    /** @use HasFactory<InventoryTransactionFactory> */
    use HasFactory;

    use HasUuids;

    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<ProductVariation, $this>
     */
    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'product_variation_id');
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The order, purchase or return that caused this movement, when there is one.
     *
     * @return MorphTo<Model, $this>
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'type' => InventoryTransactionType::class,
            'quantity' => 'integer',
        ];
    }
}
