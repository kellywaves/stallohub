<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Enums\PayoutRequestStatus;
use App\Models\Business;
use App\Models\PayoutRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A business asks StalloHub to send it part of its online balance. The business row is locked
 * so two requests at once cannot both spend the same balance, and the payout account is copied
 * onto the request.
 */
final readonly class RequestPayout
{
    use CalculatesMoney;

    private const int MINIMUM_MINOR = 100;

    public function __construct(private BusinessPayoutBalance $balance)
    {
        //
    }

    /**
     * @throws ValidationException when the business has no payout details, already has a request waiting, or asks for more than it has.
     */
    public function handle(Business $business, User $requestedBy, string $amount): PayoutRequest
    {
        return DB::transaction(function () use ($business, $requestedBy, $amount): PayoutRequest {
            $business = Business::query()->lockForUpdate()->findOrFail($business->id);
            $currency = $business->currency ?? 'GHS';

            if (blank($business->payout_account_number) || $business->payout_method === null) {
                throw ValidationException::withMessages(['amount' => __('Add your payout details first.')]);
            }

            if ($business->payoutRequests()->where('status', PayoutRequestStatus::Pending)->exists()) {
                throw ValidationException::withMessages(['amount' => __('You already have a payout request waiting.')]);
            }

            $amountMinor = self::toMinor($amount);
            $available = $this->balance->handle($business)['available'];

            if ($amountMinor < self::MINIMUM_MINOR) {
                throw ValidationException::withMessages(['amount' => __('The smallest payout is :currency :amount.', ['currency' => $currency, 'amount' => self::fromMinor(self::MINIMUM_MINOR)])]);
            }

            if ($amountMinor > self::toMinor($available)) {
                throw ValidationException::withMessages(['amount' => __('You can request at most :currency :amount.', ['currency' => $currency, 'amount' => $available])]);
            }

            return $business->payoutRequests()->create([
                'requested_by' => $requestedBy->id,
                'amount' => self::fromMinor($amountMinor),
                'currency' => $currency,
                'status' => PayoutRequestStatus::Pending,
                'payout_method' => $business->payout_method,
                'provider_name' => (string) $business->payout_bank_name,
                'account_number' => $business->payout_account_number,
                'account_name' => $business->payout_account_name,
            ]);
        });
    }
}
