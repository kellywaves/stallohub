<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BusinessInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An invitation for someone to join a business with a given role.
 *
 * Only a SHA-256 hash of the token is stored; the plain token only ever exists in the invitation link.
 *
 * @property string $id
 * @property string $business_id
 * @property string|null $name
 * @property string|null $email
 * @property string $phone
 * @property string $role
 * @property string $token
 * @property string|null $invited_by
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $accepted_at
 * @property CarbonImmutable|null $revoked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Business $business
 * @property-read User|null $inviter
 *
 * @method static BusinessInvitationFactory factory($count = null, $state = [])
 */
#[Fillable(['business_id', 'name', 'email', 'phone', 'role', 'token', 'invited_by', 'expires_at', 'accepted_at', 'revoked_at'])]
#[Hidden(['token'])]
final class BusinessInvitation extends Model
{
    /** @use HasFactory<BusinessInvitationFactory> */
    use HasFactory;

    use HasUuids;

    public const int EXPIRES_IN_DAYS = 7;

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public static function findByPlainToken(string $plainToken): ?self
    {
        return self::query()->where('token', self::hashToken($plainToken))->first();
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
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null
            && $this->revoked_at === null
            && $this->expires_at->isFuture();
    }

    /**
     * Not yet accepted or revoked. Unlike isPending(), an expired invitation is still open and can be resent.
     */
    public function isOpen(): bool
    {
        return $this->accepted_at === null && $this->revoked_at === null;
    }

    /**
     * The invitation belongs to a user who has proved the invited phone number,
     * or the invited email address when the invitation has one.
     */
    public function isFor(User $user): bool
    {
        if ($user->phone_verified_at !== null && $user->phone === $this->phone) {
            return true;
        }

        return $this->email !== null
            && $user->email !== null
            && $user->email_verified_at !== null
            && mb_strtolower($user->email) === mb_strtolower($this->email);
    }

    /**
     * Whether an account already holds the invited phone, or has verified the invited email.
     * Such a person accepts after logging in instead of registering a second account.
     */
    public function inviteeHasAccount(): bool
    {
        return User::withTrashed()
            ->where(function (Builder $query): void {
                $query->where('phone', $this->phone)
                    ->when($this->email !== null, fn (Builder $query): Builder => $query->orWhere(
                        fn (Builder $query): Builder => $query
                            ->whereRaw('lower(email) = ?', [mb_strtolower((string) $this->email)])
                            ->whereNotNull('email_verified_at'),
                    ));
            })
            ->exists();
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function forPhone(Builder $query, string $phone): void
    {
        $query->where('phone', $phone);
    }

    /**
     * Invitations that isFor() would match for this user.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function forUser(Builder $query, User $user): void
    {
        $hasVerifiedPhone = $user->phone_verified_at !== null;
        $hasVerifiedEmail = $user->email !== null && $user->email_verified_at !== null;

        if (! $hasVerifiedPhone && ! $hasVerifiedEmail) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(fn (Builder $query): Builder => $query
            ->when($hasVerifiedPhone, fn (Builder $query): Builder => $query->where('phone', $user->phone))
            ->when($hasVerifiedEmail, fn (Builder $query): Builder => $query->orWhereRaw('lower(email) = ?', [mb_strtolower((string) $user->email)])));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
