<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Enums\PaymentProvider;

/**
 * What the vendor receives from an online payment: the amount paid, less StalloHub's commission
 * and the provider's fees (its charge on the payment plus its charge on the payout). The vendor
 * bears the fees; the fee is rounded up so StalloHub never comes out short. Worked in pesewas.
 */
final readonly class CalculatePayoutBreakdown
{
    use CalculatesMoney;

    /**
     * @return array{gross: string, commission: string, fee: string, net: string}
     */
    public function handle(string $gross, PaymentProvider $provider): array
    {
        $grossMinor = self::toMinor($gross);
        $commissionMinor = (int) round($grossMinor * (float) config('services.payouts.commission_percent') / 100);
        $feeMinor = (int) ceil(round($grossMinor * (float) config("services.{$provider->value}.fee_percent") / 100, 6))
            + self::toMinor((string) config("services.{$provider->value}.transfer_fee"));

        return [
            'gross' => self::fromMinor($grossMinor),
            'commission' => self::fromMinor($commissionMinor),
            'fee' => self::fromMinor($feeMinor),
            'net' => self::fromMinor(max(0, $grossMinor - $commissionMinor - $feeMinor)),
        ];
    }
}
