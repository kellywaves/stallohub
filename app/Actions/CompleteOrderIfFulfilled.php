<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\FulfillmentStatus;
use App\Enums\InventoryTransactionType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * An order is done once it is both paid and delivered, in whichever order those happen.
 * Its reservation then becomes a sale: Release + Sale per item, so net stock is unchanged
 * but the ledger shows the goods as sold rather than held.
 *
 * Expects to run inside the caller's transaction with the order already locked.
 */
final readonly class CompleteOrderIfFulfilled
{
    public function __construct(private RecordInventoryTransaction $recordTransaction)
    {
        //
    }

    public function handle(Order $order, ?User $actingUser = null): void
    {
        $isDone = $order->status === OrderStatus::Confirmed
            && $order->isPaid()
            && $order->fulfillment_status === FulfillmentStatus::Delivered;

        if (! $isDone) {
            return;
        }

        foreach ($order->items as $item) {
            $this->recordTransaction->handle($item->variation, InventoryTransactionType::Release, $item->quantity, __('Order completed'), $actingUser, $order, enforceAvailability: false);
            $this->recordTransaction->handle($item->variation, InventoryTransactionType::Sale, -$item->quantity, __('Order completed'), $actingUser, $order, enforceAvailability: false);
        }

        $order->update([
            'status' => OrderStatus::Completed,
            'completed_at' => now(),
        ]);
    }
}
