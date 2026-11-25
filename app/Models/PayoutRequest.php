<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PayoutMethod;
use App\Enums\PayoutRequestStatus;
use Carbon\CarbonImmutable;
use Database\Factories\PayoutRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $business_id
 * @property string|null $requested_by
 * @property string|null $processed_by
 * @property string $amount
 * @property string $currency
 * @property PayoutRequestStatus $status
 * @property PayoutMethod $payout_method
 * @property string $provider_name
 * @property string $account_number
 * @property string|null $account_name
 * @property string|null $reference
 * @property string|null $note
 * @property CarbonImmutable|null $processed_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Business $business
 * @property-read User|null $requester
 * @property-read User|null $processor
 */
#[Fillable(['business_id', 'requested_by', 'processed_by', 'amount', 'currency', 'status', 'payout_method', 'provider_name', 'account_number', 'account_name', 'reference', 'note', 'processed_at'])]
#[Hidden(['account_number'])]
final class PayoutRequest extends Model
{
    /** @use HasFactory<PayoutRequestFactory> */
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
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * The account the payout goes to, without exposing the full number.
     */
    public function maskedAccount(): string
    {
        $masked = str_repeat('•', max(0, mb_strlen($this->account_number) - 4)).mb_substr($this->account_number, -4);

        return mb_trim("{$this->provider_name} {$masked}");
    }

    /**
     * @return array<string, mixed>
     */
    public function toListItem(): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'account' => $this->maskedAccount(),
            'account_name' => $this->account_name,
            'reference' => $this->reference,
            'note' => $this->note,
            'created_at' => $this->created_at->toIso8601String(),
            'processed_at' => $this->processed_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PayoutRequestStatus::class,
            'payout_method' => PayoutMethod::class,
            'account_number' => 'encrypted',
            'processed_at' => 'datetime',
        ];
    }
}
