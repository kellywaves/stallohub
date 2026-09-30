<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\PresentsPayments;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every business's payments, for support and reconciliation.
 */
final class PaymentController extends Controller
{
    use PresentsPayments;

    public function index(Request $request): Response
    {
        $this->authorize('viewPlatform', Payment::class);

        $query = $this->filterPayments(Payment::query(), $request)->with('business:id,name,slug');

        if ($request->filled('business')) {
            $query->whereHas('business', fn (Builder $business): Builder => $business->where('slug', $request->string('business')->toString()));
        }

        $payments = $query
            ->paginate((int) $request->input('per_page', 20))
            ->withQueryString()
            ->through(fn (Payment $payment): array => [
                ...$payment->toListItem(),
                'business' => $payment->business->only(['id', 'name', 'slug']),
            ]);

        return Inertia::render('admin/payments/index', [
            'payments' => $payments,
            'filters' => $request->only(['search', 'per_page', 'status', 'method', 'refund', 'from', 'to', 'business']),
            ...$this->paymentFilterOptions(),
        ]);
    }

    public function show(Request $request, Payment $payment): Response
    {
        $this->authorize('viewPlatform', Payment::class);

        return Inertia::render('admin/payments/show', [
            'payment' => [
                ...$this->paymentDetail($payment, $request->user(), withRawData: true),
                'business' => $payment->business->only(['id', 'name', 'slug']),
            ],
        ]);
    }
}
