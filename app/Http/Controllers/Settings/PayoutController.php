<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\Paystack\ListPayoutProviders;
use App\Actions\SaveBusinessPayout;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePayoutRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where the business is paid for online orders: a MoMo wallet or bank account, registered with
 * Paystack as the business's subaccount.
 */
final class PayoutController extends Controller
{
    use ResolvesCurrentBusiness;

    public function edit(ListPayoutProviders $listProviders): Response
    {
        $this->authorize('business:payouts');

        $business = $this->currentBusiness();

        return Inertia::render('settings/payouts', [
            'payout' => [
                'method' => $business->payout_method?->value,
                'bank_code' => $business->payout_bank_code,
                'bank_name' => $business->payout_bank_name,
                'account_number' => $business->maskedPayoutAccount(),
                'account_name' => $business->payout_account_name,
                'is_active' => $business->acceptsOnlinePayments(),
            ],
            'methods' => ListPayoutProviders::methods(),
            'providers' => Inertia::defer(fn (): array => $listProviders->handle($business->currency ?? 'GHS')),
            'paystackConfigured' => filled(config('services.paystack.secret_key')),
            'commissionPercent' => (float) config('services.paystack.platform_commission_percent'),
        ]);
    }

    public function update(UpdatePayoutRequest $request, SaveBusinessPayout $savePayout): RedirectResponse
    {
        $savePayout->handle(
            $this->currentBusiness(),
            $request->payoutMethod(),
            $request->string('bank_code')->toString(),
            $request->string('account_number')->toString(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payout details saved. Customers can now pay online.')]);

        return to_route('payouts.edit');
    }
}
