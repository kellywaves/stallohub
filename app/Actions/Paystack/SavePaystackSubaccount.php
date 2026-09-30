<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Enums\PayoutMethod;
use App\Exceptions\PaystackException;
use App\Models\Business;
use Illuminate\Support\Facades\Http;

/**
 * Registers (or updates) the business as a Paystack subaccount so customer payments settle into its
 * MoMo wallet or bank account, minus the platform commission.
 */
final readonly class SavePaystackSubaccount
{
    /**
     * @param  array{code: string, name: string}  $bank
     *
     * @throws PaystackException when Paystack rejects the details (e.g. an invalid account number).
     */
    public function handle(Business $business, PayoutMethod $method, array $bank, string $accountNumber): Business
    {
        $payload = [
            'business_name' => $business->name,
            'settlement_bank' => $bank['code'],
            'account_number' => $accountNumber,
            'percentage_charge' => (float) config('services.paystack.platform_commission_percent'),
            'primary_contact_email' => $business->email,
            'primary_contact_phone' => $business->phone,
        ];

        $response = filled($business->paystack_subaccount_code)
            ? Http::paystack()->put("/subaccount/{$business->paystack_subaccount_code}", $payload)
            : Http::paystack()->post('/subaccount', $payload);

        if (! $response->successful() || $response->json('status') !== true) {
            throw PaystackException::fromResponse($response, __('Paystack could not save these payout details.'));
        }

        $business->forceFill([
            'payout_method' => $method,
            'payout_bank_code' => $bank['code'],
            'payout_bank_name' => $bank['name'],
            'payout_account_number' => $accountNumber,
            'payout_account_name' => $response->json('data.account_name'),
            'paystack_subaccount_code' => $response->json('data.subaccount_code') ?? $business->paystack_subaccount_code,
        ])->save();

        return $business;
    }
}
