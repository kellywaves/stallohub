<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\BroadcastAudience;
use App\Actions\EstimateBroadcast;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Models\Broadcast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The live cost estimate while a business writes a broadcast.
 */
final class BroadcastEstimateController extends Controller
{
    use ResolvesCurrentBusiness;

    public function __invoke(Request $request, EstimateBroadcast $estimate): JsonResponse
    {
        $this->authorize('create', Broadcast::class);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'audience.ordered_within_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $business = $this->currentBusiness();
        $days = $validated['audience']['ordered_within_days'] ?? null;

        return response()->json([
            ...$estimate->handle((string) ($validated['body'] ?? ''), [
                'type' => BroadcastAudience::CUSTOMERS,
                'ordered_within_days' => $days === null ? null : (int) $days,
            ], $business),
            'balance' => $business->sms_credits,
        ]);
    }
}
