<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\Paystack\ListPaystackBanks;
use App\Actions\Paystack\SavePaystackSubaccount;
use App\Enums\PayoutMethod;
use App\Exceptions\PaystackException;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePayoutRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where the business is paid for online orders: a MoMo wallet or bank account, registered with
 * Paystack as the business's subaccount.
 */
final class PayoutController extends Controller
{
    use ResolvesCurrentBusiness;

    public function edit(ListPaystackBanks $listBanks): Response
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
            'methods' => array_map(fn (PayoutMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PayoutMethod::cases()),
            'providers' => Inertia::defer(fn (): array => $this->providers($listBanks, $business->currency ?? 'GHS')),
            'paystackConfigured' => filled(config('services.paystack.secret_key')),
            'commissionPercent' => (float) config('services.paystack.platform_commission_percent'),
        ]);
    }

    public function update(UpdatePayoutRequest $request, ListPaystackBanks $listBanks, SavePaystackSubaccount $saveSubaccount): RedirectResponse
    {
        $business = $this->currentBusiness();
        $method = $request->payoutMethod();

        $bank = collect($listBanks->handle($method, $business->currency ?? 'GHS'))
            ->firstWhere('code', $request->string('bank_code')->toString());

        if ($bank === null) {
            throw ValidationException::withMessages(['bank_code' => __('Choose a network or bank from the list.')]);
        }

        try {
            $saveSubaccount->handle($business, $method, $bank, $request->string('account_number')->toString());
        } catch (PaystackException $exception) {
            throw ValidationException::withMessages(['account_number' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payout details saved. Customers can now pay online.')]);

        return to_route('payouts.edit');
    }

    /**
     * @return array<string, list<array{code: string, name: string}>>
     */
    private function providers(ListPaystackBanks $listBanks, string $currency): array
    {
        try {
            return collect(PayoutMethod::cases())
                ->mapWithKeys(fn (PayoutMethod $method): array => [$method->value => $listBanks->handle($method, $currency)])
                ->all();
        } catch (PaystackException) {
            return [];
        }
    }
}
