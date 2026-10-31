<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SubscriptionPaymentMethod;
use Carbon\CarbonImmutable;
use Database\Factories\SubscriptionPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A monthly fee a business paid to a StalloHub agent, outside the app. Recording it texts the
 * business a receipt and moves its paid-until date forward.
 *
 * @property string $id
 * @property string $business_id
 * @property string|null $recorded_by
 * @property string $amount
 * @property string $currency
 * @property int $months
 * @property CarbonImmutable|null $covers_from Null while the store isn't live yet; filled in the day it goes live.
 * @property CarbonImmutable|null $covers_until
 * @property SubscriptionPaymentMethod $method
 * @property string|null $reference
 * @property string|null $note
 * @property CarbonImmutable $paid_on
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Business $business
 * @property-read User|null $recorder
 *
 * @method static SubscriptionPaymentFactory factory($count = null, $state = [])
 */
#[Fillable(['business_id', 'recorded_by', 'amount', 'currency', 'months', 'covers_from', 'covers_until', 'method', 'reference', 'note', 'paid_on'])]
final class SubscriptionPayment extends Model
{
    /** @use HasFactory<SubscriptionPaymentFactory> */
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
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * The short number printed on the SMS receipt, so the business and support can refer to it.
     */
    public function receiptNumber(): string
    {
        return mb_strtoupper(mb_substr(str_replace('-', '', $this->id), -8));
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'months' => 'integer',
            'covers_from' => 'date',
            'covers_until' => 'date',
            'method' => SubscriptionPaymentMethod::class,
            'paid_on' => 'date',
        ];
    }
}
