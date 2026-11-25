<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserStatus;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Passkey;
use Mirror\Contracts\Impersonatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string $id
 * @property string $name
 * @property string|null $email
 * @property string $phone
 * @property UserStatus $status
 * @property CarbonImmutable|null $email_verified_at
 * @property CarbonImmutable|null $phone_verified_at
 * @property string|null $password
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property-read Collection<int, Business> $businesses
 * @property-read Collection<int, UserStatusChange> $statusChanges
 * @property-read UserStatusChange|null $latestStatusChange
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read Collection<int, Passkey> $passkeys
 * @property-read int|null $passkeys_count
 *
 * @method static UserFactory factory($count = null, $state = [])
 * @method static Builder<static>|User newModelQuery()
 * @method static Builder<static>|User newQuery()
 * @method static Builder<static>|User query()
 * @method static Builder<static>|User whereCreatedAt($value)
 * @method static Builder<static>|User whereEmail($value)
 * @method static Builder<static>|User whereEmailVerifiedAt($value)
 * @method static Builder<static>|User whereId($value)
 * @method static Builder<static>|User whereName($value)
 * @method static Builder<static>|User wherePassword($value)
 * @method static Builder<static>|User whereRememberToken($value)
 * @method static Builder<static>|User whereTwoFactorConfirmedAt($value)
 * @method static Builder<static>|User whereTwoFactorRecoveryCodes($value)
 * @method static Builder<static>|User whereTwoFactorSecret($value)
 * @method static Builder<static>|User whereUpdatedAt($value)
 *
 * @mixin Model
 */
#[Fillable(['name', 'email', 'phone', 'status', 'password', 'email_verified_at', 'phone_verified_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
final class User extends Authenticatable implements Impersonatable, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use HasUuids;
    use Notifiable;
    use PasskeyAuthenticatable;
    use SoftDeletes;
    use TwoFactorAuthenticatable;

    /**
     * @return BelongsToMany<Business, $this, BusinessUser>
     */
    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class, 'business_users')
            ->using(BusinessUser::class)
            ->withTimestamps();
    }

    /**
     * The audit trail of this user's account status changes.
     *
     * @return HasMany<UserStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(UserStatusChange::class);
    }

    /**
     * The most recent change to this user's account status.
     *
     * @return HasOne<UserStatusChange, $this>
     */
    public function latestStatusChange(): HasOne
    {
        return $this->hasOne(UserStatusChange::class)->latest()->latest('id')->limit(1);
    }

    /**
     * Text messages go to the user's phone number.
     */
    public function routeNotificationForSms(): string
    {
        return $this->phone;
    }

    /**
     * How to reach the user: always by text message, and also by email when they have one.
     *
     * @return list<string>
     */
    public function preferredChannels(): array
    {
        return $this->email === null ? ['sms'] : ['sms', 'mail'];
    }

    /**
     * Super-admin is assigned outside any business, so it is checked with the team scope cleared.
     */
    public function isSuperAdmin(): bool
    {
        return once(function (): bool {
            $businessId = getPermissionsTeamId();

            setPermissionsTeamId(null);

            try {
                return $this->unsetRelation('roles')->hasRole(Role::SUPER_ADMIN);
            } finally {
                setPermissionsTeamId($businessId);
                $this->unsetRelation('roles');
            }
        });
    }

    /**
     * Determine whether this user can start an impersonation session.
     */
    public function canImpersonate(): bool
    {
        return $this->can('users:impersonate');
    }

    /**
     * Determine whether this user can be impersonated.
     */
    public function canBeImpersonated(): bool
    {
        return ! $this->trashed() && ! $this->isSuperAdmin();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'status' => UserStatus::class,
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
