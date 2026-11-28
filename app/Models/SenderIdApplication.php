<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SenderIdStatus;
use Carbon\CarbonImmutable;
use Database\Factories\SenderIdApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A business asking to text its customers under its own name instead of "StalloHub". StalloHub
 * registers the name with Arkesel, then approves it here.
 *
 * @property string $id
 * @property string $business_id
 * @property string $sender_id
 * @property string $purpose What the business will send, which Arkesel asks for.
 * @property SenderIdStatus $status
 * @property string|null $review_note
 * @property string|null $requested_by
 * @property string|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Business $business
 * @property-read User|null $requester
 * @property-read User|null $reviewer
 */
#[Fillable(['business_id', 'sender_id', 'purpose', 'status', 'review_note', 'requested_by', 'reviewed_by', 'reviewed_at'])]
final class SenderIdApplication extends Model
{
    /** @use HasFactory<SenderIdApplicationFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * Whether another business already uses this sender name (ignoring case).
     */
    public static function isTakenByAnotherBusiness(string $senderId, string $businessId): bool
    {
        return self::query()
            ->where('status', SenderIdStatus::Approved)
            ->where('business_id', '!=', $businessId)
            ->whereRaw('lower(sender_id) = ?', [mb_strtolower($senderId)])
            ->exists();
    }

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
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    protected function scopePendingFirst(Builder $query): void
    {
        $query->orderByRaw('case when status = ? then 0 else 1 end', [SenderIdStatus::Pending->value])->oldest();
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'status' => SenderIdStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }
}
