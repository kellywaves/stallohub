<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\SubscriptionPaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SubscriptionPaymentIndexController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('viewPlatform', SubscriptionPayment::class);

        $query = SubscriptionPayment::query()
            ->with(['business:id,name,slug', 'recorder:id,name']);

        if ($request->filled('method') && ($method = SubscriptionPaymentMethod::tryFrom($request->string('method')->toString())) !== null) {
            $query->where('method', $method);
        }

        if ($request->filled('search')) {
            $search = '%'.$request->string('search')->trim()->toString().'%';

            $query->where(fn (Builder $payments): Builder => $payments
                ->where('reference', 'like', $search)
                ->orWhere('note', 'like', $search)
                ->orWhereHas('business', fn (Builder $business): Builder => $business->where('name', 'like', $search))
                ->orWhereHas('recorder', fn (Builder $recorder): Builder => $recorder->where('name', 'like', $search)));
        }

        $payments = $query->orderByDesc('paid_on')->orderByDesc('created_at')
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString()
            ->through(fn (SubscriptionPayment $payment): array => [
                'id' => $payment->id,
                'receipt_number' => $payment->receiptNumber(),
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'months' => $payment->months,
                'covers_from' => $payment->covers_from?->toDateString(),
                'covers_until' => $payment->covers_until?->toDateString(),
                'method' => $payment->method->label(),
                'reference' => $payment->reference,
                'note' => $payment->note,
                'paid_on' => $payment->paid_on->toDateString(),
                'business' => $payment->business->only(['id', 'name', 'slug']),
                'recorder' => $payment->recorder?->name,
            ]);

        return Inertia::render('admin/subscription-payments/index', [
            'payments' => $payments,
            'filters' => $request->only(['search', 'per_page', 'method']),
            'methodOptions' => SubscriptionPaymentMethod::options(),
        ]);
    }
}
