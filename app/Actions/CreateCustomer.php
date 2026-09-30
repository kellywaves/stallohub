<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\Customer;

final readonly class CreateCustomer
{
    /**
     * A deleted customer with the same phone is brought back instead of duplicated,
     * so their past orders stay attached.
     *
     * @param  array<string, mixed>  $attributes  Phone already normalised.
     */
    public function handle(Business $business, array $attributes): Customer
    {
        $trashed = $business->customers()->onlyTrashed()->where('phone', $attributes['phone'])->first();

        if ($trashed instanceof Customer) {
            $trashed->restore();
            $trashed->update($attributes);

            return $trashed;
        }

        return $business->customers()->create($attributes);
    }
}
