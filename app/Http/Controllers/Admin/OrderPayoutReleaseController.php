<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\ReleaseOrderPayout;
use App\Enums\OrderPayoutStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Http\Controllers\Controller;
use App\Models\OrderPayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * "Pay vendor" on a reported payout, or "Retry" on a failed one.
 */
final class OrderPayoutReleaseController extends Controller
{
    public function store(Request $request, OrderPayout $orderPayout, ReleaseOrderPayout $release): RedirectResponse
    {
        $this->authorize('manage', OrderPayout::class);

        if (! in_array($orderPayout->status, [OrderPayoutStatus::Disputed, OrderPayoutStatus::Failed], true)) {
            throw new InvalidOrderTransition(__('This payout is not waiting for a decision.'));
        }

        $payout = $release->handle($orderPayout, $request->user());

        Inertia::flash('toast', match ($payout->status) {
            OrderPayoutStatus::Paid => ['type' => 'success', 'message' => __('Payout sent. The business has been told.')],
            OrderPayoutStatus::Releasing => ['type' => 'info', 'message' => __('Payout sent. Waiting for the provider to confirm it.')],
            default => ['type' => 'error', 'message' => __('The payout could not be sent: :reason', ['reason' => $payout->failure_reason])],
        });

        return back();
    }
}
