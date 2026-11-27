<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\PayoutMethod;
use App\Models\Business;
use App\Notifications\PayoutDetailsChanged;
use Illuminate\Support\Facades\Notification;

/**
 * Records where the business is paid when it requests a payout, used by Settings → Payouts and by
 * self-onboarding. Nothing is checked with a provider: StalloHub pays out by hand. Changing
 * details that were already set alerts the owners.
 */
final readonly class SaveBusinessPayout
{
    public function __construct(private ListBusinessOwners $owners)
    {
        //
    }

    public function handle(Business $business, PayoutMethod $method, string $providerName, string $accountNumber, string $accountName): Business
    {
        $hadDetails = filled($business->payout_account_number);

        $business->forceFill([
            'payout_method' => $method,
            'payout_bank_name' => $providerName,
            'payout_account_number' => $accountNumber,
            'payout_account_name' => $accountName,
        ]);

        $changed = $business->isDirty(['payout_method', 'payout_bank_name', 'payout_account_number', 'payout_account_name']);

        // A Paystack recipient is tied to the old account; the next payout creates one for the new details.
        if ($changed) {
            $business->paystack_recipient_code = null;
        }

        $business->save();

        if ($hadDetails && $changed) {
            Notification::send(
                $this->owners->handle($business),
                new PayoutDetailsChanged($business, (string) $business->maskedPayoutAccount(), $providerName),
            );
        }

        return $business;
    }
}
