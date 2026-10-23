<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\OrderStatusEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change to an order's status, payment status or fulfillment status, recorded by the Order
 * model whenever one of them changes. Customers read these as the order's tracking history, so
 * an event holds no names or amounts; its wording comes from description().
 *
 * @property string $id
 * @property string $order_id
 * @property string $field
 * @property string $value
 * @property CarbonImmutable|null $created_at
 * @property-read Order $order
 *
 * @method static OrderStatusEventFactory factory($count = null, $state = [])
 */
#[Fillable(['order_id', 'field', 'value'])]
final class OrderStatusEvent extends Model
{
    /** @use HasFactory<OrderStatusEventFactory> */
    use HasFactory;

    use HasUuids;

    public const null UPDATED_AT = null;

    /**
     * The order fields whose changes are recorded, in the order they are written when one update
     * changes several (payment is received, then the order is confirmed).
     */
    public const array TRACKED_FIELDS = ['payment_status', 'fulfillment_status', 'status'];

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * What the customer reads; null for a change not worth telling them about.
     */
    public function description(): ?string
    {
        return match ("{$this->field}:{$this->value}") {
            'status:pending' => __('Order placed'),
            'status:confirmed' => __('Order confirmed by the shop'),
            'status:completed' => __('Order completed'),
            'status:cancelled' => __('Order cancelled'),
            'status:expired' => __('Order expired before payment'),
            'payment_status:paid' => __('Payment received'),
            'payment_status:failed' => __('Payment failed'),
            'payment_status:refunded' => __('Payment refunded'),
            'payment_status:partially_refunded' => __('Payment partly refunded'),
            'fulfillment_status:preparing' => __('The shop is preparing your order'),
            'fulfillment_status:ready' => __('Your order is packed and ready'),
            'fulfillment_status:assigned' => __('A rider has been assigned'),
            'fulfillment_status:picked_up' => __('The rider has picked up your order'),
            'fulfillment_status:out_for_delivery' => __('Out for delivery'),
            'fulfillment_status:delivered' => __('Delivered'),
            default => null,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
