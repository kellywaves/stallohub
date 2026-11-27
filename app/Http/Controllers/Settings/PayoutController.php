<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\BusinessPayoutBalance;
use App\Actions\SaveBusinessPayout;
use App\Enums\MobileMoneyNetwork;
use App\Enums\PayoutMethod;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePayoutRequest;
use App\Models\Business;
use App\Models\OrderPayout;
use App\Models\PayoutRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where the business is paid when it requests a payout: a MoMo wallet or bank account. StalloHub
 * collects online payments into its own wallet and pays businesses out by hand.
 */
final class PayoutController extends Controller
{
    use ResolvesCurrentBusiness;

    public function edit(BusinessPayoutBalance $balance): Response
    {
        $this->authorize('business:payouts');

        $business = $this->currentBusiness();

        return Inertia::render('settings/payouts', [
            'payout' => $business->payoutDetails(),
            'methods' => array_map(fn (PayoutMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PayoutMethod::cases()),
            'networks' => MobileMoneyNetwork::options(),
            'onlinePaymentsEnabled' => Business::onlinePaymentsEnabled(),
            'commissionPercent' => (float) config('services.payouts.commission_percent'),
            'balance' => $balance->handle($business),
            'payoutRequests' => $business->payoutRequests()->limit(20)->get()->map(fn (PayoutRequest $request): array => $request->toListItem()),
            'orderPayouts' => $business->orderPayouts()
                ->with(['order:id,order_number', 'payment:id,currency'])
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (OrderPayout $payout): array => [
                    'id' => $payout->id,
                    'order_number' => $payout->order->order_number,
                    'status' => $payout->status->value,
                    'status_label' => $payout->status->label(),
                    'currency' => $payout->payment->currency,
                    'gross' => $payout->gross,
                    'commission' => $payout->commission,
                    'fee' => $payout->fee,
                    'net' => $payout->net,
                    'release_due_at' => $payout->release_due_at?->toIso8601String(),
                    'paid_at' => $payout->paid_at?->toIso8601String(),
                ]),
        ]);
    }

    public function update(UpdatePayoutRequest $request, SaveBusinessPayout $savePayout): RedirectResponse
    {
        $savePayout->handle(
            $this->currentBusiness(),
            $request->payoutMethod(),
            $request->providerName(),
            $request->string('account_number')->toString(),
            $request->string('account_name')->trim()->toString(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payout details saved.')]);

        return to_route('payouts.edit');
    }
}
