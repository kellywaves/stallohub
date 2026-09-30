<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A webhook or verification response from the payment provider, stored exactly as received.
 *
 * @property string $id
 * @property string|null $payment_id
 * @property string $event
 * @property string|null $reference
 * @property array<string, mixed> $payload
 * @property CarbonImmutable|null $processed_at
 * @property CarbonImmutable $created_at
 * @property-read Payment|null $payment
 */
#[Fillable(['payment_id', 'event', 'reference', 'payload', 'processed_at'])]
final class PaymentTransaction extends Model
{
    use HasUuids;

    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * A plain-language name for the event, for the payment timeline and webhook log.
     */
    public function label(): string
    {
        return match ($this->event) {
            'charge.success' => __('Paystack confirmed the charge'),
            'callback.verify' => __('Checked with Paystack after checkout'),
            'refund.requested' => __('Refund requested'),
            'refund.pending' => __('Refund pending'),
            'refund.processing' => __('Refund processing'),
            'refund.needs-attention' => __('Refund needs attention'),
            'refund.failed' => __('Refund failed'),
            'refund.processed' => __('Refund completed'),
            default => $this->event,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toTimelineItem(bool $withPayload = false): array
    {
        return [
            'id' => $this->id,
            'event' => $this->event,
            'label' => $this->label(),
            'status' => isset($this->payload['status']) ? (string) $this->payload['status'] : null,
            'gateway_response' => $this->payload['gateway_response'] ?? null,
            'processed' => $this->processed_at !== null,
            'created_at' => $this->created_at->toIso8601String(),
            'payload' => $withPayload ? $this->payload : null,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
