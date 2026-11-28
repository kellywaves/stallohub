<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BroadcastStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BroadcastFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A bulk SMS: from a business to its customers (paid with SMS credits), or from StalloHub to
 * businesses when business_id is null (free). Recipients are frozen when it starts.
 *
 * @property string $id
 * @property string|null $business_id Null for a platform broadcast from StalloHub.
 * @property string $body
 * @property array{type: string, ordered_within_days?: int|null, statuses?: list<string>|null} $audience
 * @property string|null $sender_id Frozen at start; null sends as the platform default.
 * @property BroadcastStatus $status
 * @property string|null $failure_reason
 * @property CarbonImmutable $scheduled_at
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 * @property int $recipients_count
 * @property int $sent_count
 * @property int $failed_count
 * @property int $credits_charged
 * @property string|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Business|null $business
 * @property-read User|null $creator
 */
#[Fillable(['business_id', 'body', 'audience', 'sender_id', 'status', 'failure_reason', 'scheduled_at', 'started_at', 'finished_at', 'recipients_count', 'sent_count', 'failed_count', 'credits_charged', 'created_by'])]
final class Broadcast extends Model
{
    /** @use HasFactory<BroadcastFactory> */
    use HasFactory;

    use HasUuids;

    public const string INSUFFICIENT_CREDITS = 'insufficient_credits';

    public const string QUEUE_FAILED = 'queue_failed';

    public function isPlatform(): bool
    {
        return $this->business_id === null;
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<BroadcastRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(BroadcastRecipient::class);
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'status' => BroadcastStatus::class,
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'recipients_count' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
            'credits_charged' => 'integer',
        ];
    }
}
