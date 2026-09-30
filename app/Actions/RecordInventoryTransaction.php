<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\InventoryTransactionType;
use App\Exceptions\InsufficientStockException;
use App\Models\InventoryTransaction;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only way stock changes: appends a ledger entry and moves the variation's running total with it,
 * in one transaction, so stock_quantity always equals the sum of the ledger.
 */
final readonly class RecordInventoryTransaction
{
    /**
     * @param  int  $quantity  Signed change: positive adds stock, negative removes it.
     * @param  bool  $enforceAvailability  Off when moving stock that is already set aside (a reservation becoming a sale).
     *
     * @throws InvalidArgumentException when the sign does not match the transaction type.
     * @throws InsufficientStockException when a tracked product would go below zero.
     */
    public function handle(
        ProductVariation $variation,
        InventoryTransactionType $type,
        int $quantity,
        ?string $notes = null,
        ?User $createdBy = null,
        ?Model $reference = null,
        bool $enforceAvailability = true,
    ): InventoryTransaction {
        $this->ensureQuantityMatchesType($type, $quantity);

        return DB::transaction(function () use ($variation, $type, $quantity, $notes, $createdBy, $reference, $enforceAvailability): InventoryTransaction {
            /** @var ProductVariation $locked */
            $locked = ProductVariation::query()->with('product')->lockForUpdate()->findOrFail($variation->id);

            if ($enforceAvailability && $locked->product->track_stock && $locked->stock_quantity + $quantity < 0) {
                throw new InsufficientStockException($locked, abs($quantity));
            }

            $transaction = InventoryTransaction::query()->create([
                'business_id' => $locked->product->business_id,
                'product_id' => $locked->product_id,
                'product_variation_id' => $locked->id,
                'type' => $type,
                'quantity' => $quantity,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'notes' => $notes,
                'created_by' => $createdBy?->id,
            ]);

            $locked->increment('stock_quantity', $quantity);
            $variation->stock_quantity = $locked->stock_quantity;

            return $transaction;
        });
    }

    private function ensureQuantityMatchesType(InventoryTransactionType $type, int $quantity): void
    {
        $direction = $type->direction();

        $isValid = $quantity !== 0 && ($direction === 0 || $quantity * $direction > 0);

        if (! $isValid) {
            throw new InvalidArgumentException(sprintf(
                'A %s must %s stock.',
                $type->value,
                match ($direction) {
                    1 => 'add',
                    -1 => 'remove',
                    default => 'change',
                },
            ));
        }
    }
}
