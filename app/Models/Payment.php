<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\CalculatesMoney;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Enums\RefundStatus;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One attempt to collect an order's total through a payment provider.
 *
 * @property string $id
 * @property string $business_id
 * @property string $order_id
 * @property string $reference
 * @property PaymentProvider $provider
 * @property string $amount
 * @property string $currency
 * @property PaymentMethod|null $method
 * @property PaymentAttemptStatus $status
 * @property string|null $provider_transaction_id
 * @property array<string, mixed>|null $metadata
 * @property bool $requires_refund
 * @property RefundStatus|null $refund_status
 * @property string|null $provider_refund_id
 * @property string|null $refund_requested_by
 * @property CarbonImmutable|null $refund_requested_at
 * @property CarbonImmutable|null $refunded_at
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Business $business
 * @property-read Order $order
 * @property-read User|null $refundRequester
 * @property-read Collection<int, PaymentTransaction> $transactions
 *
 * @method static PaymentFactory factory($count = null, $state = [])
 */
#[Fillable([
    'business_id', 'order_id', 'reference', 'provider', 'amount', 'currency', 'method', 'status',
    'provider_transaction_id', 'metadata', 'requires_refund', 'paid_at',
    'refund_status', 'provider_refund_id', 'refund_requested_by', 'refund_requested_at', 'refunded_at',
])]
final class Payment extends Model
{
    use CalculatesMoney;

    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * The vendor's held share of this payment, once it was applied to its order.
     *
     * @return HasOne<OrderPayout, $this>
     */
    public function orderPayout(): HasOne
    {
        return $this->hasOne(OrderPayout::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function refundRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refund_requested_by');
    }

    /**
     * Only money that could not be applied to its order is refunded, once.
     */
    public function canBeRefunded(): bool
    {
        return $this->requires_refund
            && $this->status === PaymentAttemptStatus::Success
            && $this->refund_status !== RefundStatus::Processed;
    }

    /**
     * What the customer actually paid, which is what is owed back when the payment is refunded.
     * It differs from the attempt's amount when Moolre reported a short or over-payment.
     */
    public function refundAmount(): string
    {
        $paid = $this->metadata['paid_amount'] ?? null;

        return is_numeric($paid) ? self::fromMinor((int) round((float) $paid * 100)) : (string) $this->amount;
    }

    /**
     * Still owed back to the customer: flagged, and no refund has gone through yet.
     */
    public function isRefundOutstanding(): bool
    {
        return $this->requires_refund && $this->refund_status !== RefundStatus::Processed;
    }

    /**
     * What Moolre reported about the successful payment, limited to what a merchant needs to
     * recognise and reconcile it (never the full payload).
     *
     * @return array{transaction_id: string|null, payer: string|null, network_reference: string|null}
     */
    public function chargeDetails(): array
    {
        $charge = $this->transactions
            ->filter(fn (PaymentTransaction $transaction): bool => (int) ($transaction->payload['txstatus'] ?? 0) === 1)
            ->last()?->payload ?? [];

        return [
            'transaction_id' => isset($charge['transactionid']) ? (string) $charge['transactionid'] : $this->provider_transaction_id,
            'payer' => isset($charge['payer']) ? (string) $charge['payer'] : null,
            'network_reference' => isset($charge['thirdpartyref']) ? (string) $charge['thirdpartyref'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toListItem(): array
    {
        return [
            ...$this->only(['id', 'reference', 'amount', 'currency', 'requires_refund', 'paid_at', 'created_at']),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'method' => $this->method?->label(),
            'refund_status' => $this->refund_status?->value,
            'refund_status_label' => $this->refund_status?->label(),
            'refund_outstanding' => $this->isRefundOutstanding(),
            'refund_amount' => $this->refundAmount(),
            'order' => $this->order === null ? null : [
                'id' => $this->order->id,
                'order_number' => $this->order->order_number,
                'customer' => $this->order->customer?->only(['id', 'name', 'phone']),
            ],
        ];
    }

    /**
     * @return HasMany<PaymentTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class)->orderBy('created_at');
    }

    /**
     * Payments still owed back to the customer (see isRefundOutstanding()).
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function refundOutstanding(Builder $query): void
    {
        $query->where('requires_refund', true)
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('refund_status')
                ->orWhere('refund_status', '!=', RefundStatus::Processed));
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'provider' => PaymentProvider::class,
            'method' => PaymentMethod::class,
            'status' => PaymentAttemptStatus::class,
            'metadata' => 'array',
            'requires_refund' => 'boolean',
            'paid_at' => 'datetime',
            'refund_status' => RefundStatus::class,
            'refund_requested_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }
}
