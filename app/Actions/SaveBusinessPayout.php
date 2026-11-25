<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\PayoutMethod;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PayoutDetailsChanged;
use Illuminate\Support\Facades\Notification;

/**
 * Records where the business is paid when it requests a payout, used by Settings → Payouts and by
 * self-onboarding. Nothing is checked with a provider: StalloHub pays out by hand. Changing
 * details that were already set alerts the owners.
 */
final readonly class SaveBusinessPayout
{
    public function __construct(private WithinBusinessScope $withinBusiness)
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

        $business->save();

        if ($hadDetails && $changed) {
            Notification::send(
                $this->owners($business),
                new PayoutDetailsChanged($business, (string) $business->maskedPayoutAccount(), $providerName),
            );
        }

        return $business;
    }

    /**
     * @return list<User>
     */
    private function owners(Business $business): array
    {
        return $this->withinBusiness->handle($business->id, fn (): array => $business->members()->get()
            ->filter(fn (User $member): bool => $member->unsetRelation('roles')->hasRole(Role::BUSINESS_OWNER))
            ->values()
            ->all());
    }
}
