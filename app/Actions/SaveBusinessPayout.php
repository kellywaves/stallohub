<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Paystack\ListPaystackBanks;
use App\Actions\Paystack\SavePaystackSubaccount;
use App\Enums\PayoutMethod;
use App\Exceptions\PaystackException;
use App\Models\Business;
use Illuminate\Validation\ValidationException;

/**
 * Registers where the business is paid for online orders, used by Settings → Payouts and by
 * self-onboarding. The network or bank must be one Paystack lists for the business's currency.
 */
final readonly class SaveBusinessPayout
{
    public function __construct(
        private ListPaystackBanks $listBanks,
        private SavePaystackSubaccount $saveSubaccount,
    ) {
        //
    }

    /**
     * @throws ValidationException when the bank is unknown or Paystack rejects the account.
     */
    public function handle(Business $business, PayoutMethod $method, string $bankCode, string $accountNumber): Business
    {
        $bank = collect($this->listBanks->handle($method, $business->currency ?? 'GHS'))
            ->firstWhere('code', $bankCode);

        if ($bank === null) {
            throw ValidationException::withMessages(['bank_code' => __('Choose a network or bank from the list.')]);
        }

        try {
            return $this->saveSubaccount->handle($business, $method, $bank, $accountNumber);
        } catch (PaystackException $exception) {
            throw ValidationException::withMessages(['account_number' => $exception->getMessage()]);
        }
    }
}
