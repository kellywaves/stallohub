<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SmsCreditReason;
use Carbon\CarbonImmutable;
use Database\Factories\SmsCreditTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change to a business's SMS credit balance: a top-up, a broadcast's cost, or a refund for
 * texts that failed. Rows are never edited; the business's sms_credits column is their running sum.
 *
 * @property string $id
 * @property string $business_id
 * @property int $credits Positive when credits are added, negative when spent.
 * @property int $balance_after
 * @property SmsCreditReason $reason
 * @property string|null $amount_paid
 * @property string|null $reference
 * @property string|null $note
 * @property string|null $broadcast_id
 * @property string|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Business $business
 * @property-read User|null $creator
 */
#[Fillable(['business_id', 'credits', 'balance_after', 'reason', 'amount_paid', 'reference', 'note', 'broadcast_id', 'created_by'])]
final class SmsCreditTransaction extends Model
{
    /** @use HasFactory<SmsCreditTransactionFactory> */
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'credits' => 'integer',
            'balance_after' => 'integer',
            'reason' => SmsCreditReason::class,
            'amount_paid' => 'decimal:2',
        ];
    }
}
