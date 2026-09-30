<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Three independent states: status (lifecycle), payment_status (money) and fulfillment_status (goods).
 * State changes go through the order actions, which also keep the reserved stock in step.
 *
 * @property string $id
 * @property string $business_id
 * @property string|null $customer_id
 * @property string|null $created_by
 * @property int $order_number
 * @property string $public_token
 * @property OrderStatus $status
 * @property PaymentStatus $payment_status
 * @property FulfillmentStatus $fulfillment_status
 * @property string $subtotal
 * @property string $discount
 * @property string $tax
 * @property string $total
 * @property PaymentMethod $payment_method
 * @property string|null $delivery_address
 * @property string|null $delivery_city
 * @property string|null $delivery_region
 * @property string|null $delivery_landmark
 * @property string|null $notes
 * @property OrderSource $source
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Business $business
 * @property-read Customer|null $customer
 * @property-read User|null $creator
 * @property-read Collection<int, OrderItem> $items
 * @property-read Collection<int, InventoryTransaction> $inventoryTransactions
 *
 * @method static OrderFactory factory($count = null, $state = [])
 */
#[Fillable([
    'business_id', 'customer_id', 'created_by', 'order_number', 'public_token',
    'status', 'payment_status', 'fulfillment_status',
    'subtotal', 'discount', 'tax', 'total', 'payment_method',
    'delivery_address', 'delivery_city', 'delivery_region', 'delivery_landmark', 'notes',
    'source', 'expires_at', 'paid_at', 'completed_at',
])]
#[Hidden(['public_token'])]
final class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

    public const int FIRST_ORDER_NUMBER = 1001;

    /**
     * An unpaid order is expired after this long, releasing its reserved stock.
     */
    public const int UNTOUCHED_HOLD_HOURS = 24;

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('created_at');
    }

    /**
     * Stock movements this order caused (reservations, releases and sales).
     *
     * @return MorphMany<InventoryTransaction, $this>
     */
    public function inventoryTransactions(): MorphMany
    {
        return $this->morphMany(InventoryTransaction::class, 'reference');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    /**
     * Paid orders and goods already with a rider cannot be cancelled in the app.
     */
    public function canBeCancelled(): bool
    {
        return ! $this->status->isFinal()
            && ! $this->isPaid()
            && ! $this->fulfillment_status->hasLeftTheShop();
    }

    /**
     * The customer can confirm or correct where to deliver until the goods are being prepared.
     */
    public function acceptsDeliveryChanges(): bool
    {
        return ! $this->status->isFinal() && $this->fulfillment_status === FulfillmentStatus::Unfulfilled;
    }

    /**
     * Goods are only prepared and sent once the order is paid, one step at a time.
     */
    public function nextFulfillmentStep(): ?FulfillmentStatus
    {
        if ($this->status->isFinal() || ! $this->isPaid()) {
            return null;
        }

        return $this->fulfillment_status->next();
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function dueToExpire(Builder $query): void
    {
        $query->where('status', OrderStatus::Pending)
            ->where('payment_status', '!=', PaymentStatus::Paid)
            ->where('fulfillment_status', FulfillmentStatus::Unfulfilled)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'order_number' => 'integer',
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'fulfillment_status' => FulfillmentStatus::class,
            'payment_method' => PaymentMethod::class,
            'source' => OrderSource::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
