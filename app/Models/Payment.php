<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\CalculatesMoney;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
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

/**
 * One attempt to collect an order's total through a payment provider.
 *
 * @property string $id
 * @property string $business_id
 * @property string $order_id
 * @property string $reference
 * @property string $provider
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

    public const string PROVIDER_PAYSTACK = 'paystack';

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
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
     * Only money that could not be applied to its order is refunded from here; a refund that
     * failed may be tried again.
     */
    public function canBeRefunded(): bool
    {
        return $this->requires_refund
            && $this->status === PaymentAttemptStatus::Success
            && $this->provider_transaction_id !== null
            && ! ($this->refund_status?->blocksNewRefund() ?? false);
    }

    /**
     * Still owed back to the customer: flagged, and no refund has gone through yet.
     */
    public function isRefundOutstanding(): bool
    {
        return $this->requires_refund && $this->refund_status !== RefundStatus::Processed;
    }

    /**
     * What Paystack reported about the successful charge, limited to what a merchant needs to
     * recognise and reconcile it (never the full payload).
     *
     * @return array{channel: string|null, card: string|null, provider: string|null, fees: string|null, gateway_response: string|null, ip_address: string|null}
     */
    public function chargeDetails(): array
    {
        $charge = $this->transactions
            ->filter(fn (PaymentTransaction $transaction): bool => ($transaction->payload['status'] ?? null) === 'success'
                && in_array($transaction->event, ['charge.success', 'callback.verify', 'request.verify'], true))
            ->last()?->payload ?? [];

        $authorization = (array) ($charge['authorization'] ?? []);
        $last4 = $authorization['last4'] ?? null;

        return [
            'channel' => $charge['channel'] ?? null,
            'card' => $last4 === null ? null : mb_trim(($authorization['card_type'] ?? '').' •••• '.$last4),
            'provider' => $authorization['bank'] ?? null,
            'fees' => isset($charge['fees']) ? self::fromMinor((int) $charge['fees']) : null,
            'gateway_response' => $charge['gateway_response'] ?? null,
            'ip_address' => $charge['ip_address'] ?? null,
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
