<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\CalculatesMoney;
use App\Enums\CouponStatus;
use App\Enums\CouponType;
use Carbon\CarbonImmutable;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A code customers or staff enter to take money off an order's subtotal.
 *
 * @property string $id
 * @property string $business_id
 * @property string $code
 * @property CouponType $type
 * @property string $value
 * @property string|null $minimum_order_amount
 * @property string|null $maximum_discount
 * @property int|null $usage_limit
 * @property int|null $usage_limit_per_customer
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $expires_at
 * @property CouponStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Business $business
 * @property-read Collection<int, CouponRedemption> $redemptions
 *
 * @method static CouponFactory factory($count = null, $state = [])
 */
#[Fillable([
    'business_id', 'code', 'type', 'value', 'minimum_order_amount', 'maximum_discount',
    'usage_limit', 'usage_limit_per_customer', 'starts_at', 'expires_at', 'status',
])]
final class Coupon extends Model
{
    use CalculatesMoney;

    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

    /**
     * Codes are matched without regard to case or surrounding spaces.
     */
    public static function normalizeCode(string $code): string
    {
        return mb_strtoupper(mb_trim($code));
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * @return HasMany<CouponRedemption, $this>
     */
    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /**
     * Uses that count against the limits: on orders that were not cancelled or expired.
     *
     * @return HasMany<CouponRedemption, $this>
     */
    public function activeRedemptions(): HasMany
    {
        return $this->redemptions()->whereNull('released_at');
    }

    /**
     * What the coupon takes off a subtotal, in minor units: never more than the subtotal itself,
     * and a percentage never more than its maximum_discount.
     */
    public function discountFor(int $subtotalMinor): int
    {
        $discount = match ($this->type) {
            CouponType::Percentage => intdiv($subtotalMinor * self::toMinor($this->value), 10_000),
            CouponType::Fixed => self::toMinor($this->value),
        };

        if ($this->type === CouponType::Percentage && $this->maximum_discount !== null) {
            $discount = min($discount, self::toMinor($this->maximum_discount));
        }

        return max(0, min($discount, $subtotalMinor));
    }

    /**
     * Whether the coupon can be used right now, and why not.
     *
     * @return array{value: string, label: string}
     */
    public function availability(?int $activeUses = null): array
    {
        $activeUses ??= $this->activeRedemptions()->count();

        [$value, $label] = match (true) {
            $this->status === CouponStatus::Inactive => ['inactive', __('Inactive')],
            $this->starts_at?->isFuture() === true => ['scheduled', __('Scheduled')],
            $this->expires_at?->isPast() === true => ['expired', __('Expired')],
            $this->usage_limit !== null && $activeUses >= $this->usage_limit => ['used_up', __('Used up')],
            default => ['active', __('Active')],
        };

        return ['value' => $value, 'label' => $label];
    }

    /**
     * A short description for lists and receipts, e.g. "10% off (max GHS 50.00)".
     */
    public function summary(string $currency): string
    {
        return match ($this->type) {
            CouponType::Percentage => mb_rtrim(mb_rtrim($this->value, '0'), '.').'% off'
                .($this->maximum_discount !== null ? " (max {$currency} {$this->maximum_discount})" : ''),
            CouponType::Fixed => "{$currency} {$this->value} off",
        };
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function withCode(Builder $query, string $code): void
    {
        $query->where('code', self::normalizeCode($code));
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'status' => CouponStatus::class,
            'value' => 'decimal:2',
            'minimum_order_amount' => 'decimal:2',
            'maximum_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'usage_limit_per_customer' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
