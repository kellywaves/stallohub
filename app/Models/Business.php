<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\GenerateBusinessOrderPrefix;
use App\Enums\BusinessStatus;
use App\Enums\BusinessType;
use App\Enums\MobileMoneyNetwork;
use App\Enums\PaymentProvider;
use App\Enums\PayoutMethod;
use App\Enums\SenderIdStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property string|null $order_prefix The start of every order's tracking code, unique across shops; never changes.
 * @property BusinessType|null $type
 * @property string|null $description
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $city
 * @property string|null $region
 * @property string|null $country
 * @property float|null $latitude
 * @property float|null $longitude
 * @property string|null $mapbox_id
 * @property string|null $currency
 * @property BusinessStatus $status
 * @property string|null $created_by
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $reviewed_at
 * @property string|null $reviewed_by
 * @property string|null $review_note
 * @property CarbonImmutable|null $subscription_paid_until The monthly fee is due again on this date; null until the store first goes live.
 * @property CarbonImmutable|null $last_status_reminded_at
 * @property int $sms_credits Prepaid SMS credits; only AddSmsCredits and SpendSmsCredits change it.
 * @property-read User|null $creator
 * @property-read User|null $reviewer
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Collection<int, User> $members
 * @property-read Collection<int, Category> $categories
 * @property-read Collection<int, Product> $products
 * @property-read Collection<int, Customer> $customers
 * @property-read Collection<int, Order> $orders
 * @property-read Collection<int, Payment> $payments
 * @property-read Collection<int, Coupon> $coupons
 * @property-read Collection<int, BusinessInvitation> $invitations
 * @property-read Collection<int, SubscriptionPayment> $subscriptionPayments
 * @property PayoutMethod|null $payout_method
 * @property string|null $payout_bank_name
 * @property string|null $payout_account_number
 * @property string|null $paystack_recipient_code
 * @property string|null $paystack_recipient_for
 * @property string|null $payout_account_name
 *
 * @method static BusinessFactory factory($count = null, $state = [])
 */
#[Hidden(['payout_account_number'])]
#[Fillable(['name', 'type', 'description', 'email', 'phone', 'address', 'city', 'region', 'country', 'latitude', 'longitude', 'mapbox_id', 'currency', 'status', 'created_by', 'submitted_at', 'reviewed_at', 'reviewed_by', 'review_note', 'subscription_paid_until', 'last_status_reminded_at'])]
final class Business extends Model implements HasMedia
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory;

    use HasSlug;
    use HasUuids;
    use InteractsWithMedia;
    use SoftDeletes;

    public const string LOGO_COLLECTION = 'logo';

    public const string COVER_COLLECTION = 'cover';

    /**
     * Online payments are on: PAYMENT_PROVIDER names a provider and its keys are set (for Moolre,
     * including the webhook secret: without it every webhook is refused and payments would go unconfirmed).
     */
    public static function onlinePaymentsEnabled(): bool
    {
        return PaymentProvider::active() !== null;
    }

    /**
     * Moolre credentials are set, whatever the switch says. Payments already under way are still
     * confirmed after online payments are switched off.
     */
    public static function moolreConfigured(): bool
    {
        return filled(config('services.moolre.user'))
            && filled(config('services.moolre.public_key'))
            && filled(config('services.moolre.account_number'));
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsToMany<User, $this, BusinessUser>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'business_users')
            ->using(BusinessUser::class)
            ->withTimestamps();
    }

    /**
     * @return HasMany<PayoutRequest, $this>
     */
    public function payoutRequests(): HasMany
    {
        return $this->hasMany(PayoutRequest::class)->latest();
    }

    /**
     * The merchant who applied through self-onboarding; null for businesses a super-admin onboarded.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * @return HasMany<BusinessInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(BusinessInvitation::class);
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Coupon, $this>
     */
    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    /**
     * @return HasMany<OrderPayout, $this>
     */
    public function orderPayouts(): HasMany
    {
        return $this->hasMany(OrderPayout::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /**
     * @return HasMany<SenderIdApplication, $this>
     */
    public function senderIdApplications(): HasMany
    {
        return $this->hasMany(SenderIdApplication::class);
    }

    /**
     * The business's own SMS sender name, once StalloHub approved it; null sends as StalloHub.
     */
    public function approvedSenderId(): ?string
    {
        return $this->senderIdApplications()->where('status', SenderIdStatus::Approved)->value('sender_id');
    }

    /**
     * @return HasMany<SmsCreditTransaction, $this>
     */
    public function smsCreditTransactions(): HasMany
    {
        return $this->hasMany(SmsCreditTransaction::class);
    }

    /**
     * The last day the store stays live without paying its overdue fee.
     */
    public function subscriptionGraceEndsOn(): ?CarbonImmutable
    {
        return $this->subscription_paid_until?->addDays((int) config('app.subscription.grace_days'));
    }

    /**
     * How to pay the monthly fee ("GHS 50 by mobile money to …, reference: Shop"), worded the same
     * in every message so a business can always check an agent's request against it.
     */
    public function subscriptionPaymentInstructions(): string
    {
        $subscription = config('app.subscription');

        return __(':currency :fee by mobile money to :number (:name), reference: :shop', [
            'currency' => $subscription['currency'],
            'fee' => $subscription['monthly_fee'],
            'number' => $subscription['pay_to_number'],
            'name' => $subscription['pay_to_name'],
            'shop' => $this->name,
        ]);
    }

    /**
     * Customers can pay online whenever the platform has online payments switched on; the money
     * goes to the platform's Moolre wallet and the business requests it as a payout.
     */
    public function acceptsOnlinePayments(): bool
    {
        return self::onlinePaymentsEnabled();
    }

    /**
     * Where payouts go, for the payout forms, with the account number masked.
     *
     * @return array{method: string|null, provider: string|null, network: string|null, bank_name: string|null, account_number: string|null, account_name: string|null}
     */
    public function payoutDetails(): array
    {
        $network = $this->payoutNetwork();

        return [
            'method' => $this->payout_method?->value,
            'provider' => $this->payout_bank_name,
            'network' => $this->payout_method === PayoutMethod::MobileMoney ? $network?->value : null,
            'bank_name' => $this->payout_method === PayoutMethod::Bank ? $this->payout_bank_name : null,
            'account_number' => $this->maskedPayoutAccount(),
            'account_name' => $this->payout_account_name,
        ];
    }

    /**
     * The mobile money network payouts go to, from the network name saved with the payout details.
     */
    public function payoutNetwork(): ?MobileMoneyNetwork
    {
        return collect(MobileMoneyNetwork::cases())->first(fn (MobileMoneyNetwork $network): bool => $network->label() === $this->payout_bank_name);
    }

    /**
     * The payout account for display, without exposing the full number.
     */
    public function maskedPayoutAccount(): ?string
    {
        if (blank($this->payout_account_number)) {
            return null;
        }

        return str_repeat('•', max(0, mb_strlen($this->payout_account_number) - 4)).mb_substr($this->payout_account_number, -4);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::LOGO_COLLECTION)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml']);

        $this->addMediaCollection(self::COVER_COLLECTION)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections(self::LOGO_COLLECTION)
            ->fit(Fit::Contain, 128, 128)
            ->nonQueued();

        $this->addMediaConversion('banner')
            ->performOnCollections(self::COVER_COLLECTION)
            ->fit(Fit::Crop, 1500, 500)
            ->nonQueued();
    }

    public function logoUrl(string $conversion = ''): string
    {
        return $this->getFirstMediaUrl(self::LOGO_COLLECTION, $conversion);
    }

    /**
     * The wide banner shown across the top of the business's mini store.
     */
    public function coverUrl(string $conversion = ''): string
    {
        return $this->getFirstMediaUrl(self::COVER_COLLECTION, $conversion);
    }

    /**
     * What the business edit forms (settings and admin) are filled with.
     *
     * @return array<string, mixed>
     */
    public function editableDetails(): array
    {
        return [
            ...$this->only([
                'id', 'name', 'slug', 'description', 'email', 'phone',
                'address', 'city', 'region', 'country', 'latitude', 'longitude', 'mapbox_id', 'currency',
            ]),
            'type' => $this->type?->value,
            'logo_url' => $this->logoUrl('thumb') ?: null,
            'cover_url' => $this->coverUrl('banner') ?: null,
        ];
    }

    /**
     * Every new shop takes its tracking-code prefix from its name straight away, so it is fixed
     * before the first order.
     */
    protected static function booted(): void
    {
        self::creating(function (Business $business): void {
            $business->order_prefix ??= app(GenerateBusinessOrderPrefix::class)->handle($business->name);
        });

        // The monthly fee is first due on the day the store goes live, however it got there. Any
        // months paid while the application was in review start counting from that day.
        self::saving(function (Business $business): void {
            if ($business->status !== BusinessStatus::Active || $business->subscription_paid_until !== null) {
                return;
            }

            $paidUntil = now()->startOfDay()->toImmutable();

            if ($business->exists) {
                $business->subscriptionPayments()->whereNull('covers_from')->oldest()->get()
                    ->each(function (SubscriptionPayment $payment) use (&$paidUntil): void {
                        $payment->update(['covers_from' => $paidUntil, 'covers_until' => $paidUntil = $paidUntil->addMonthsNoOverflow($payment->months)]);
                    });
            }

            $business->subscription_paid_until = $paidUntil;
        });
    }

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'type' => BusinessType::class,
            'status' => BusinessStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'payout_method' => PayoutMethod::class,
            'payout_account_number' => 'encrypted',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'subscription_paid_until' => 'date',
            'sms_credits' => 'integer',
            'last_status_reminded_at' => 'immutable_datetime',
        ];
    }
}
