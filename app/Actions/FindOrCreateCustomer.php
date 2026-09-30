<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\Customer;

/**
 * Repeat buyers are recognised by phone number, so their orders collect on one customer record.
 */
final readonly class FindOrCreateCustomer
{
    private const array DETAILS = ['email', 'landmark'];

    /**
     * Filled together, so an address never mixes one place's city with another's coordinates.
     */
    private const array LOCATION = ['address', 'city', 'region', 'country', 'latitude', 'longitude', 'mapbox_id'];

    public function __construct(private NormalizePhoneNumber $normalizePhone)
    {
        //
    }

    /**
     * An existing customer keeps their name; only details they are missing get filled in.
     *
     * @param  array{name: string, phone: string, email?: string|null, address?: string|null, city?: string|null, region?: string|null, country?: string|null, latitude?: float|null, longitude?: float|null, mapbox_id?: string|null, landmark?: string|null}  $data
     */
    public function handle(Business $business, array $data): Customer
    {
        $phone = $this->normalizePhone->handle($data['phone'], $business->country);

        $customer = $business->customers()->withTrashed()->where('phone', $phone)->first();

        if ($customer === null) {
            return $business->customers()->create([
                ...array_intersect_key($data, array_flip([...self::DETAILS, ...self::LOCATION, 'name'])),
                'phone' => $phone,
            ]);
        }

        if ($customer->trashed()) {
            $customer->restore();
        }

        $missing = collect(self::DETAILS)
            ->filter(fn (string $field): bool => blank($customer->{$field}) && filled($data[$field] ?? null))
            ->mapWithKeys(fn (string $field): array => [$field => $data[$field]])
            ->all();

        if (blank($customer->address) && filled($data['address'] ?? null)) {
            $missing = [
                ...$missing,
                ...collect(self::LOCATION)->mapWithKeys(fn (string $field): array => [$field => $data[$field] ?? null])->all(),
            ];
        }

        if ($missing !== []) {
            $customer->update($missing);
        }

        return $customer;
    }
}
