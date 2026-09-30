<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CancelOrder;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

final class OrderCancellationController extends Controller
{
    public function store(Request $request, Order $order, CancelOrder $cancelOrder): RedirectResponse
    {
        $this->authorize('update', $order);

        $cancelOrder->handle($order, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order cancelled. Its stock is available again.')]);

        return back();
    }
}
