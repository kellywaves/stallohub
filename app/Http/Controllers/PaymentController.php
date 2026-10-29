<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PresentsPayments;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Models\Payment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PaymentController extends Controller
{
    use PresentsPayments;
    use ResolvesCurrentBusiness;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Payment::class);

        $business = $this->currentBusiness();

        $payments = $this->filterPayments($business->payments()->getQuery(), $request)
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString()
            ->through(fn (Payment $payment): array => $payment->toListItem());

        return Inertia::render('payments/index', [
            'payments' => $payments,
            'filters' => $request->only(['search', 'per_page', 'status', 'method', 'refund', 'from', 'to']),
            'refundsOutstanding' => $business->payments()->refundOutstanding()->count(),
            ...$this->paymentFilterOptions(),
        ]);
    }

    public function show(Request $request, Payment $payment): Response
    {
        $this->authorize('view', $payment);

        return Inertia::render('payments/show', [
            'payment' => $this->paymentDetail($payment, $request->user()),
        ]);
    }
}
