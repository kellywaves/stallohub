<?php

declare(strict_types=1);

namespace App\Enums;

enum FulfillmentStatus: string
{
    case Unfulfilled = 'unfulfilled';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Assigned = 'assigned';
    case PickedUp = 'picked_up';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';

    public function label(): string
    {
        return match ($this) {
            self::Unfulfilled => 'Unfulfilled',
            self::Preparing => 'Preparing',
            self::Ready => 'Ready',
            self::Assigned => 'Assigned',
            self::PickedUp => 'Picked up',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
        };
    }

    /**
     * Steps in the order they happen.
     */
    public function position(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    /**
     * Fulfillment moves one step at a time, so the only allowed move is to the next step.
     */
    public function next(): ?self
    {
        return self::cases()[$this->position() + 1] ?? null;
    }

    /**
     * Once a rider has the goods, the order can no longer be cancelled in the app.
     */
    public function hasLeftTheShop(): bool
    {
        return $this->position() >= self::PickedUp->position();
    }
}
