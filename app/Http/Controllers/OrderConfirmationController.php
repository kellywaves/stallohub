<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\ConfirmOrder;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class OrderConfirmationController extends Controller
{
    public function store(Order $order, ConfirmOrder $confirmOrder): RedirectResponse
    {
        $this->authorize('update', $order);

        $confirmOrder->handle($order);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order confirmed. You can start preparing it.')]);

        return back();
    }
}
