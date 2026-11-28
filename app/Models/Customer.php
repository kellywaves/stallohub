<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A buyer of one business. No account is needed: the business recognises them by phone number.
 *
 * @property string $id
 * @property string $business_id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $city
 * @property string|null $region
 * @property string|null $country
 * @property float|null $latitude
 * @property float|null $longitude
 * @property string|null $mapbox_id
 * @property string|null $landmark
 * @property string|null $notes
 * @property CarbonImmutable|null $sms_opted_out_at Set when the customer asked not to get promotional texts; order texts still go out.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Business $business
 * @property-read Collection<int, Order> $orders
 *
 * @method static CustomerFactory factory($count = null, $state = [])
 */
#[Fillable(['business_id', 'name', 'phone', 'email', 'address', 'city', 'region', 'country', 'latitude', 'longitude', 'mapbox_id', 'landmark', 'notes', 'sms_opted_out_at'])]
final class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return array<string, string>
     */
    /**
     * Customers who may get promotional texts (broadcasts).
     *
     * @param  Builder<self>  $query
     */
    protected function scopeReceivesPromotions(Builder $query): void
    {
        $query->whereNull('sms_opted_out_at');
    }

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'sms_opted_out_at' => 'datetime',
        ];
    }
}
