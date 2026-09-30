<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\BusinessApplicationChecklist;
use App\Actions\Paystack\ListPayoutProviders;
use App\Actions\SaveBusinessPayout;
use App\Http\Controllers\Concerns\ResolvesBusinessApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePayoutRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where the business is paid for online orders. Required wherever Paystack is set up.
 */
final class ApplicationPaymentController extends Controller
{
    use ResolvesBusinessApplication;

    public function edit(Request $request, ListPayoutProviders $listProviders): Response
    {
        $business = $this->editableApplication($request->user());

        return Inertia::render('onboarding/payment', [
            'application' => $this->applicationSummary($business),
            'payout' => [
                'method' => $business->payout_method?->value,
                'bank_code' => $business->payout_bank_code,
                'bank_name' => $business->payout_bank_name,
                'account_number' => $business->maskedPayoutAccount(),
                'account_name' => $business->payout_account_name,
                'is_active' => filled($business->paystack_subaccount_code),
            ],
            'methods' => ListPayoutProviders::methods(),
            'providers' => Inertia::defer(fn (): array => $listProviders->handle($business->currency ?? 'GHS')),
            'paymentRequired' => BusinessApplicationChecklist::paymentRequired(),
        ]);
    }

    public function update(UpdatePayoutRequest $request, SaveBusinessPayout $savePayout): RedirectResponse
    {
        $savePayout->handle(
            $this->editableApplication($request->user()),
            $request->payoutMethod(),
            $request->string('bank_code')->toString(),
            $request->string('account_number')->toString(),
        );

        return to_route('onboarding.review');
    }
}
