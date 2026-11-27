<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentProvider;
use Carbon\CarbonImmutable;
use Database\Factories\OrderPayoutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The vendor's share of one online-paid order: held until the customer confirms receipt or the
 * waiting period passes, then transferred through the provider that collected the payment.
 *
 * @property string $id
 * @property string $order_id
 * @property string $business_id
 * @property string $payment_id
 * @property PaymentProvider $provider
 * @property string $gross
 * @property string $commission
 * @property string $fee
 * @property string $net
 * @property string|null $customer_phone
 * @property OrderPayoutStatus $status
 * @property CarbonImmutable|null $delivered_at
 * @property CarbonImmutable|null $release_due_at
 * @property CarbonImmutable|null $confirmed_at
 * @property string|null $receipt_code_hash
 * @property CarbonImmutable|null $released_at
 * @property CarbonImmutable|null $paid_at
 * @property int $attempts
 * @property string|null $transfer_reference
 * @property list<string>|null $previous_transfer_references
 * @property string|null $paid_reference
 * @property string|null $provider_transfer_id
 * @property string|null $failure_reason
 * @property CarbonImmutable|null $disputed_at
 * @property string|null $dispute_note
 * @property string|null $resolved_by
 * @property CarbonImmutable|null $resolved_at
 * @property string|null $resolution
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Order $order
 * @property-read Business $business
 * @property-read Payment $payment
 * @property-read User|null $resolver
 */
#[Fillable([
    'order_id', 'business_id', 'payment_id', 'provider', 'gross', 'commission', 'fee', 'net', 'customer_phone', 'status',
    'delivered_at', 'release_due_at', 'confirmed_at', 'receipt_code_hash', 'released_at', 'paid_at', 'attempts',
    'transfer_reference', 'previous_transfer_references', 'paid_reference', 'provider_transfer_id', 'failure_reason',
    'disputed_at', 'dispute_note', 'resolved_by', 'resolved_at', 'resolution',
])]
#[Hidden(['receipt_code_hash'])]
final class OrderPayout extends Model
{
    /** @use HasFactory<OrderPayoutFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * The attributes for starting a new transfer attempt: a fresh reference, keeping the old one so
     * a late success for it is still recognised (see ApplyTransferUpdate).
     *
     * @return array{attempts: int, transfer_reference: string, previous_transfer_references: list<string>|null}
     */
    public function nextAttempt(): array
    {
        $attempt = $this->attempts + 1;
        $previous = array_values(array_filter([...($this->previous_transfer_references ?? []), $this->transfer_reference]));

        return [
            'attempts' => $attempt,
            'transfer_reference' => 'po_'.str_replace('-', '', $this->id).'_'.$attempt,
            'previous_transfer_references' => $previous === [] ? null : $previous,
        ];
    }

    /**
     * Whether the code is the one texted to the customer on delivery.
     */
    public function matchesReceiptCode(?string $code): bool
    {
        return filled($code) && $this->receipt_code_hash !== null && hash_equals($this->receipt_code_hash, hash('sha256', (string) $code));
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => PaymentProvider::class,
            'status' => OrderPayoutStatus::class,
            'gross' => 'decimal:2',
            'commission' => 'decimal:2',
            'fee' => 'decimal:2',
            'net' => 'decimal:2',
            'delivered_at' => 'datetime',
            'release_due_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'released_at' => 'datetime',
            'paid_at' => 'datetime',
            'disputed_at' => 'datetime',
            'resolved_at' => 'datetime',
            'attempts' => 'integer',
            'previous_transfer_references' => 'array',
        ];
    }
}
