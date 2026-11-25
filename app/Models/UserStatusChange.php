<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserStatus;
use Carbon\CarbonImmutable;
use Database\Factories\UserStatusChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An audit record of one change to a user's account status.
 *
 * @property string $id
 * @property string $user_id
 * @property string|null $changed_by
 * @property UserStatus $from_status
 * @property UserStatus $to_status
 * @property string|null $reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read User|null $changedBy
 *
 * @method static UserStatusChangeFactory factory($count = null, $state = [])
 */
#[Fillable(['changed_by', 'from_status', 'to_status', 'reason'])]
final class UserStatusChange extends Model
{
    /** @use HasFactory<UserStatusChangeFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * The user whose status changed.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The user who made the change, if they still exist.
     *
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => UserStatus::class,
            'to_status' => UserStatus::class,
        ];
    }
}
