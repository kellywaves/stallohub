<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\MarkOrderPayoutNotSent;
use App\Http\Controllers\Controller;
use App\Models\OrderPayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * "Not sent" on a stuck payout the admin checked on the provider's dashboard.
 */
final class OrderPayoutFailureController extends Controller
{
    public function store(Request $request, OrderPayout $orderPayout, MarkOrderPayoutNotSent $markNotSent): RedirectResponse
    {
        $this->authorize('manage', OrderPayout::class);

        $markNotSent->handle($orderPayout, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Marked as not sent. You can retry it now.')]);

        return back();
    }
}
