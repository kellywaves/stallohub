<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentAttemptStatus;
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
use Illuminate\Database\Eloquent\Relations\HasOne;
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
 * @property string|null $tracking_code The short code customers type into /track, e.g. KOFI-AMS-1042.
 * @property string $public_token
 * @property OrderStatus $status
 * @property PaymentStatus $payment_status
 * @property FulfillmentStatus $fulfillment_status
 * @property string $subtotal
 * @property string $discount
 * @property string|null $coupon_id
 * @property string $coupon_discount
 * @property string $tax
 * @property string $total
 * @property PaymentMethod $payment_method
 * @property string|null $delivery_address
 * @property string|null $delivery_city
 * @property string|null $delivery_region
 * @property string|null $delivery_country
 * @property float|null $delivery_latitude
 * @property float|null $delivery_longitude
 * @property string|null $delivery_mapbox_id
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
 * @property-read Collection<int, Payment> $payments
 * @property-read Coupon|null $coupon
 * @property-read Collection<int, CouponRedemption> $couponRedemptions
 * @property-read Collection<int, InventoryTransaction> $inventoryTransactions
 * @property-read Collection<int, OrderStatusEvent> $statusEvents
 *
 * @method static OrderFactory factory($count = null, $state = [])
 */
#[Fillable([
    'business_id', 'customer_id', 'created_by', 'order_number', 'public_token',
    'status', 'payment_status', 'fulfillment_status',
    'subtotal', 'discount', 'coupon_id', 'coupon_discount', 'tax', 'total', 'payment_method',
    'delivery_address', 'delivery_city', 'delivery_region', 'delivery_country',
    'delivery_latitude', 'delivery_longitude', 'delivery_mapbox_id', 'delivery_landmark', 'notes',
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
     * An order is not expired while a checkout started this recently may still complete.
     */
    public const int PAYMENT_GRACE_MINUTES = 30;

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

    /**
     * Newest first, as the customer reads them.
     *
     * @return HasMany<OrderStatusEvent, $this>
     */
    public function statusEvents(): HasMany
    {
        return $this->hasMany(OrderStatusEvent::class)->latest()->orderByDesc('id');
    }

    /**
     * The vendor's held share, for orders paid online.
     *
     * @return HasOne<OrderPayout, $this>
     */
    public function payout(): HasOne
    {
        return $this->hasOne(OrderPayout::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest()->orderByDesc('id');
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class)->withTrashed();
    }

    /**
     * @return HasMany<CouponRedemption, $this>
     */
    public function couponRedemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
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
     * Goods are only prepared and sent once the order is paid or the merchant has confirmed it
     * (pay on delivery), one step at a time.
     */
    public function nextFulfillmentStep(): ?FulfillmentStatus
    {
        if ($this->status->isFinal() || ($this->status !== OrderStatus::Confirmed && ! $this->isPaid())) {
            return null;
        }

        return $this->fulfillment_status->next();
    }

    /**
     * Every status change is recorded as it is saved, whichever action made it, so the
     * tracking history cannot miss a step.
     */
    protected static function booted(): void
    {
        self::created(function (Order $order): void {
            $order->statusEvents()->create(['field' => 'status', 'value' => $order->status->value]);
        });

        self::updated(function (Order $order): void {
            foreach (OrderStatusEvent::TRACKED_FIELDS as $field) {
                if ($order->wasChanged($field)) {
                    $order->statusEvents()->create(['field' => $field, 'value' => $order->{$field}->value]);
                }
            }
        });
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
            ->whereDoesntHave('payments', fn (Builder $payments): Builder => $payments
                ->where('status', PaymentAttemptStatus::Pending)
                ->where('created_at', '>', now()->subMinutes(self::PAYMENT_GRACE_MINUTES)))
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
            'coupon_discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'delivery_latitude' => 'float',
            'delivery_longitude' => 'float',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
