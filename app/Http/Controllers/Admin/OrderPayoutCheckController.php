<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\CheckOrderPayoutTransfer;
use App\Enums\OrderPayoutStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderPayout;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * "Check with provider" on a payout that has been sending too long.
 */
final class OrderPayoutCheckController extends Controller
{
    public function store(OrderPayout $orderPayout, CheckOrderPayoutTransfer $check): RedirectResponse
    {
        $this->authorize('manage', OrderPayout::class);

        $payout = $check->handle($orderPayout);

        Inertia::flash('toast', match ($payout?->status) {
            null => ['type' => 'info', 'message' => __('Moolre cannot be asked from here. Check the transfer in the Moolre dashboard, then mark it paid or not sent.')],
            OrderPayoutStatus::Paid => ['type' => 'success', 'message' => __('The provider confirmed the payout. The business has been told.')],
            OrderPayoutStatus::Failed => ['type' => 'error', 'message' => __('The provider says the payout did not go through. You can retry it.')],
            default => ['type' => 'info', 'message' => __('The provider has no final answer yet.')],
        });

        return back();
    }
}
