<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every Paystack webhook and verification we recorded, including ones that matched no payment.
 */
final class PaymentEventController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewPlatform', Payment::class);

        $query = PaymentTransaction::query()->with('payment:id,business_id,reference', 'payment.business:id,name');

        if ($request->filled('event')) {
            $query->where('event', $request->string('event')->toString());
        }

        match ($request->string('matched')->toString()) {
            'yes' => $query->whereNotNull('payment_id'),
            'no' => $query->whereNull('payment_id'),
            default => null,
        };

        if ($request->filled('search')) {
            $query->where('reference', 'like', '%'.$request->string('search')->trim()->toString().'%');
        }

        $events = $query->latest('created_at')
            ->paginate((int) $request->input('per_page', 25))
            ->withQueryString()
            ->through(fn (PaymentTransaction $transaction): array => [
                ...$transaction->toTimelineItem(withPayload: true),
                'reference' => $transaction->reference,
                'payment' => $transaction->payment === null ? null : [
                    'id' => $transaction->payment->id,
                    'business' => $transaction->payment->business?->name,
                ],
            ]);

        return Inertia::render('admin/payment-events/index', [
            'events' => $events,
            'filters' => $request->only(['search', 'per_page', 'event', 'matched']),
            'eventOptions' => PaymentTransaction::query()->distinct()->orderBy('event')->pluck('event')
                ->map(fn (string $event): array => ['value' => $event, 'label' => $event])
                ->values(),
        ]);
    }
}
