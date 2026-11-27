<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ConfirmOrderReceived;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * The customer confirms a delivered online-paid order arrived, with the code from their text message.
 */
final class OrderReceiptController extends Controller
{
    public function store(Request $request, Order $order, ConfirmOrderReceived $confirm): RedirectResponse
    {
        $confirm->handle($order, $request->string('code')->toString() ?: null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks for confirming. The shop will be paid.')]);

        return back();
    }
}
