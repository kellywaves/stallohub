<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Enums\MobileMoneyNetwork;
use App\Enums\PayoutMethod;
use App\Models\Business;

/**
 * Where a business's payout can be sent automatically: a mobile money network and local number
 * ("0241234567"). Bank accounts are paid by hand (no provider bank code is stored), so they and
 * missing details come back as the failure reason instead.
 */
final readonly class ResolvePayoutDestination
{
    public const string BANK_MANUAL = 'bank_manual';

    public const string NO_PAYOUT_DETAILS = 'no_payout_details';

    /**
     * Identifies the payout details a cached Paystack recipient was created for.
     */
    public function fingerprint(Business $business): string
    {
        return hash('sha256', implode('|', [$business->payout_method?->value, $business->payout_bank_name, $business->payout_account_number, $business->payout_account_name]));
    }

    /**
     * @return array{network: MobileMoneyNetwork, number: string, name: string}|string The destination, or why there is none.
     */
    public function handle(Business $business): array|string
    {
        if ($business->payout_method === PayoutMethod::Bank) {
            return self::BANK_MANUAL;
        }

        $network = $business->payoutNetwork();
        $digits = preg_replace('/\D+/', '', (string) $business->payout_account_number) ?? '';

        if ($business->payout_method !== PayoutMethod::MobileMoney || $network === null || $digits === '') {
            return self::NO_PAYOUT_DETAILS;
        }

        $local = match (true) {
            str_starts_with($digits, '233') => '0'.mb_substr($digits, 3),
            str_starts_with($digits, '0') => $digits,
            default => '0'.$digits,
        };

        return ['network' => $network, 'number' => $local, 'name' => (string) ($business->payout_account_name ?: $business->name)];
    }
}
