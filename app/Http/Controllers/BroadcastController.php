<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateBroadcast;
use App\Actions\RenderBroadcastMessage;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Controllers\Concerns\ShowsBroadcasts;
use App\Http\Requests\StoreBroadcastRequest;
use App\Models\Broadcast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A business texting its customers in bulk, paid with its SMS credits.
 */
final class BroadcastController extends Controller
{
    use ResolvesCurrentBusiness;
    use ShowsBroadcasts;

    public function index(): Response
    {
        $this->authorize('viewAny', Broadcast::class);

        $business = $this->currentBusiness();

        return Inertia::render('broadcasts/index', [
            'broadcasts' => Broadcast::query()
                ->where('business_id', $business->id)
                ->with('creator:id,name')
                ->latest()
                ->paginate(20)
                ->through(fn (Broadcast $broadcast): array => $this->broadcastListItem($broadcast)),
            'credits' => $business->sms_credits,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Broadcast::class);

        $business = $this->currentBusiness();

        return Inertia::render('broadcasts/create', [
            'placeholders' => RenderBroadcastMessage::PLACEHOLDERS,
            'credits' => $business->sms_credits,
            'creditPrice' => (string) config('services.sms.credit_price'),
            'payTo' => [
                'number' => config('app.subscription.pay_to_number'),
                'name' => config('app.subscription.pay_to_name'),
            ],
            'senderId' => $business->approvedSenderId(),
            'defaultSenderId' => (string) config('services.arkesel.sender_id'),
            'businessName' => $business->name,
            'customersCount' => $business->customers()->receivesPromotions()->count(),
        ]);
    }

    public function store(StoreBroadcastRequest $request, CreateBroadcast $create): RedirectResponse
    {
        $sendAt = $request->sendAt();

        $broadcast = $create->handle($request->user(), $this->currentBusiness(), (string) $request->validated('body'), $request->audience(), $sendAt);

        Inertia::flash('toast', ['type' => 'success', 'message' => $sendAt === null
            ? __('Sending now. You can follow it here.')
            : __('Scheduled for :time.', ['time' => $sendAt->toDayDateTimeString()])]);

        return to_route('broadcasts.show', $broadcast);
    }

    public function show(Request $request, Broadcast $broadcast): Response
    {
        $this->authorize('view', $broadcast);

        return Inertia::render('broadcasts/show', $this->broadcastPage($request, $broadcast));
    }
}
