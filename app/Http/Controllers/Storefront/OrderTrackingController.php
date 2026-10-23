<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\AssignOrderTrackingCode;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where a customer types one or more tracking codes to see how their orders are going. Codes are
 * short and guessable, unlike the order link's token, so each result is a status summary only:
 * no items, amounts, names, addresses or link to the full order. Its history says when each step
 * happened and nothing about who did it.
 */
final class OrderTrackingController extends Controller
{
    public const int MAX_CODES = 10;

    public function show(Request $request): Response
    {
        $validated = $request->validate([
            'codes' => ['sometimes', 'array', 'max:'.self::MAX_CODES],
            'codes.*' => ['nullable', 'string', 'max:32'],
        ]);

        $codes = collect($validated['codes'] ?? [])
            ->filter()
            ->map(fn (string $code): string => AssignOrderTrackingCode::normalize($code))
            ->filter()
            ->unique()
            ->values();

        $orders = $codes->isEmpty() ? collect() : Order::query()
            ->whereIn('tracking_code', $codes)
            ->whereHas('business')
            ->with('business:id,name,slug', 'business.media', 'statusEvents')
            ->withCount('items')
            ->get()
            ->keyBy('tracking_code');

        return Inertia::render('public/track', [
            'codes' => $codes,
            'maxCodes' => self::MAX_CODES,
            'results' => $codes->map(fn (string $code): array => ($order = $orders->get($code)) === null
                ? ['code' => $code, 'found' => false]
                : [
                    'code' => $code,
                    'found' => true,
                    'business' => [
                        'name' => $order->business->name,
                        'logo_url' => $order->business->logoUrl('thumb') ?: null,
                    ],
                    'status' => $order->status->value,
                    'payment_status' => $order->payment_status->value,
                    'fulfillment_status' => $order->fulfillment_status->value,
                    'items_count' => $order->getAttribute('items_count'),
                    'placed_at' => $order->created_at?->toIso8601String(),
                    'history' => $order->statusEvents
                        ->map(fn (OrderStatusEvent $event): array => ['description' => $event->description(), 'at' => $event->created_at?->toIso8601String()])
                        ->filter(fn (array $event): bool => $event['description'] !== null)
                        ->values(),
                ]),
        ]);
    }
}
