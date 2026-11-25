<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\RequestPayout;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Requests\StorePayoutRequestRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * A business asks StalloHub to pay out part of its online balance.
 */
final class PayoutRequestController extends Controller
{
    use ResolvesCurrentBusiness;

    public function store(StorePayoutRequestRequest $request, RequestPayout $requestPayout): RedirectResponse
    {
        $payout = $requestPayout->handle($this->currentBusiness(), $request->user(), $request->string('amount')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payout of :currency :amount requested. We will let you know once it is sent.', ['currency' => $payout->currency, 'amount' => $payout->amount])]);

        return to_route('payouts.edit');
    }
}
