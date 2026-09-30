<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\InventoryTransactionType;
use App\Models\Order;
use App\Models\User;

/**
 * Puts the stock an open order was holding back on the shelf (order cancelled or expired).
 */
final readonly class ReleaseOrderReservation
{
    public function __construct(private RecordInventoryTransaction $recordTransaction)
    {
        //
    }

    public function handle(Order $order, string $reason, ?User $actingUser = null): void
    {
        foreach ($order->items as $item) {
            $this->recordTransaction->handle(
                $item->variation,
                InventoryTransactionType::Release,
                $item->quantity,
                $reason,
                $actingUser,
                $order,
            );
        }
    }
}
