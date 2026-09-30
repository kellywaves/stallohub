<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Enums\PayoutMethod;
use App\Exceptions\PaystackException;

/**
 * The MoMo networks and banks a business can be paid into, per payout method. Empty when Paystack
 * cannot be reached, so the page still renders.
 */
final readonly class ListPayoutProviders
{
    public function __construct(private ListPaystackBanks $listBanks)
    {
        //
    }

    /**
     * @return array<string, list<array{code: string, name: string}>>
     */
    public function handle(string $currency): array
    {
        try {
            return collect(PayoutMethod::cases())
                ->mapWithKeys(fn (PayoutMethod $method): array => [$method->value => $this->listBanks->handle($method, $currency)])
                ->all();
        } catch (PaystackException) {
            return [];
        }
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function methods(): array
    {
        return array_map(fn (PayoutMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PayoutMethod::cases());
    }
}
