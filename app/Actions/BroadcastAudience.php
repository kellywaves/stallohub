<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Models\Broadcast;
use App\Models\Business;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

/**
 * Works out who a broadcast goes to. A business's broadcast reaches its own customers who have not
 * opted out of promotional texts, optionally only those who ordered in the last N days. A
 * platform broadcast reaches businesses with the chosen statuses (active by default) on their own
 * phone, or the phone of the person who applied. Anyone appearing twice (same phone) is texted once.
 *
 * @phpstan-type Recipient array{name: string, phone: string, customer_id: string|null, recipient_business_id: string|null, placeholders: array<string, string|null>}
 * @phpstan-type Audience array{type: string, ordered_within_days?: int|null, statuses?: list<string>|null}
 */
final readonly class BroadcastAudience
{
    public const string CUSTOMERS = 'customers';

    public const string BUSINESSES = 'businesses';

    /**
     * @return LazyCollection<int, Recipient>
     */
    public function handle(Broadcast $broadcast): LazyCollection
    {
        return $this->recipients($broadcast->audience, $broadcast->business);
    }

    /**
     * How many people the audience would reach right now.
     *
     * @param  Audience  $audience
     */
    public function count(array $audience, ?Business $business): int
    {
        return $this->recipients($audience, $business)->count();
    }

    /**
     * @param  Audience  $audience
     * @return LazyCollection<int, Recipient>
     */
    private function recipients(array $audience, ?Business $business): LazyCollection
    {
        $recipients = $audience['type'] === self::CUSTOMERS
            ? ($business instanceof Business ? $this->customers($business, $audience['ordered_within_days'] ?? null) : LazyCollection::empty())
            : $this->businesses($audience['statuses'] ?? []);

        return $this->withoutDuplicates($recipients);
    }

    /**
     * @return LazyCollection<int, Recipient>
     */
    private function customers(Business $business, ?int $orderedWithinDays): LazyCollection
    {
        return Customer::query()
            ->where('business_id', $business->id)
            ->receivesPromotions()
            ->when($orderedWithinDays !== null, fn (Builder $query) => $query->whereHas(
                'orders',
                fn (Builder $query) => $query->where('created_at', '>=', now()->subDays((int) $orderedWithinDays)),
            ))
            ->lazyById(200)
            ->map(fn (Customer $customer): array => $this->customerRecipient($customer, $business));
    }

    /**
     * @param  list<string>  $statuses
     * @return LazyCollection<int, Recipient>
     */
    private function businesses(array $statuses): LazyCollection
    {
        $statuses = $statuses === [] ? [BusinessStatus::Active->value] : $statuses;

        return Business::query()
            ->whereIn('status', $statuses)
            ->with('creator:id,name,phone')
            ->lazyById(200)
            ->map(fn (Business $business): ?array => $this->businessRecipient($business))
            ->filter();
    }

    /**
     * @return Recipient
     */
    private function customerRecipient(Customer $customer, Business $business): array
    {
        return [
            'name' => $customer->name,
            'phone' => $customer->phone,
            'customer_id' => $customer->id,
            'recipient_business_id' => null,
            'placeholders' => [
                'first_name' => $this->firstName($customer->name),
                'name' => $customer->name,
                'business_name' => $business->name,
            ],
        ];
    }

    /**
     * @return Recipient|null
     */
    private function businessRecipient(Business $business): ?array
    {
        $phone = $business->phone ?? $business->creator?->phone;

        if (blank($phone)) {
            return null;
        }

        $ownerName = $business->creator?->name;

        return [
            'name' => $business->name,
            'phone' => (string) $phone,
            'customer_id' => null,
            'recipient_business_id' => $business->id,
            'placeholders' => [
                'first_name' => $ownerName === null ? null : $this->firstName($ownerName),
                'name' => $ownerName,
                'business_name' => $business->name,
            ],
        ];
    }

    private function firstName(string $name): string
    {
        return explode(' ', mb_trim($name))[0];
    }

    /**
     * @param  LazyCollection<int, Recipient>  $recipients
     * @return LazyCollection<int, Recipient>
     */
    private function withoutDuplicates(LazyCollection $recipients): LazyCollection
    {
        return LazyCollection::make(function () use ($recipients) {
            $seen = [];

            foreach ($recipients as $recipient) {
                if (isset($seen[$recipient['phone']])) {
                    continue;
                }

                $seen[$recipient['phone']] = true;

                yield $recipient;
            }
        });
    }
}
