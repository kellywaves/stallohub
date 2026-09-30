<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\StartOrderPayment;
use App\Exceptions\PaystackException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

final class PublicOrderPaymentController extends Controller
{
    /**
     * Sends the customer to Paystack checkout for the order's current total.
     */
    public function store(Order $order, StartOrderPayment $startPayment): Response|RedirectResponse
    {
        try {
            return Inertia::location($startPayment->handle($order));
        } catch (PaystackException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }
    }
}
