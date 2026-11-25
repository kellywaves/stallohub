<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\BusinessApplicationChecklist;
use App\Actions\SaveBusinessPayout;
use App\Enums\MobileMoneyNetwork;
use App\Enums\PayoutMethod;
use App\Http\Controllers\Concerns\ResolvesBusinessApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePayoutRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where the business is paid out. Required while online payments are switched on.
 */
final class ApplicationPaymentController extends Controller
{
    use ResolvesBusinessApplication;

    public function edit(Request $request): Response
    {
        $business = $this->editableApplication($request->user());

        return Inertia::render('onboarding/payment', [
            'application' => $this->applicationSummary($business),
            'payout' => $business->payoutDetails(),
            'methods' => array_map(fn (PayoutMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PayoutMethod::cases()),
            'networks' => MobileMoneyNetwork::options(),
            'paymentRequired' => BusinessApplicationChecklist::paymentRequired(),
        ]);
    }

    public function update(UpdatePayoutRequest $request, SaveBusinessPayout $savePayout): RedirectResponse
    {
        $savePayout->handle(
            $this->editableApplication($request->user()),
            $request->payoutMethod(),
            $request->providerName(),
            $request->string('account_number')->toString(),
            $request->string('account_name')->trim()->toString(),
        );

        return to_route('onboarding.review');
    }
}
