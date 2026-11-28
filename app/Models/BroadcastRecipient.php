<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeliveryStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BroadcastRecipientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One person a broadcast went to, with the exact text they were sent and what it cost.
 *
 * @property string $id
 * @property string $broadcast_id
 * @property string|null $customer_id
 * @property string|null $recipient_business_id
 * @property string $name
 * @property string $phone
 * @property string $message
 * @property int $segments
 * @property DeliveryStatus $status
 * @property string|null $error
 * @property CarbonImmutable|null $sent_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Broadcast $broadcast
 */
#[Fillable(['broadcast_id', 'customer_id', 'recipient_business_id', 'name', 'phone', 'message', 'segments', 'status', 'error', 'sent_at'])]
final class BroadcastRecipient extends Model
{
    /** @use HasFactory<BroadcastRecipientFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return BelongsTo<Broadcast, $this>
     */
    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class);
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'segments' => 'integer',
            'status' => DeliveryStatus::class,
            'sent_at' => 'datetime',
        ];
    }
}
