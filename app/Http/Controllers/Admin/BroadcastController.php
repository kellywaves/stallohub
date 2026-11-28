<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\CancelBroadcast;
use App\Actions\CreateBroadcast;
use App\Actions\RenderBroadcastMessage;
use App\Enums\BusinessStatus;
use App\Http\Controllers\Concerns\ShowsBroadcasts;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlatformBroadcastRequest;
use App\Models\Broadcast;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * StalloHub texting businesses in bulk: announcements, fee changes, reminders. Free.
 */
final class BroadcastController extends Controller
{
    use ShowsBroadcasts;

    public function index(): Response
    {
        $this->authorize('viewPlatform', Broadcast::class);

        return Inertia::render('admin/broadcasts/index', [
            'broadcasts' => Broadcast::query()
                ->whereNull('business_id')
                ->with('creator:id,name')
                ->latest()
                ->paginate(20)
                ->through(fn (Broadcast $broadcast): array => $this->broadcastListItem($broadcast)),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('viewPlatform', Broadcast::class);

        return Inertia::render('admin/broadcasts/create', [
            'placeholders' => RenderBroadcastMessage::PLACEHOLDERS,
            'statuses' => array_map(fn (BusinessStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
                'count' => Business::query()->where('status', $status)->count(),
            ], BusinessStatus::cases()),
        ]);
    }

    public function store(StorePlatformBroadcastRequest $request, CreateBroadcast $create): RedirectResponse
    {
        $sendAt = $request->sendAt();

        $broadcast = $create->handle($request->user(), null, (string) $request->validated('body'), $request->audience(), $sendAt);

        Inertia::flash('toast', ['type' => 'success', 'message' => $sendAt === null
            ? __('Sending now. You can follow it here.')
            : __('Scheduled for :time.', ['time' => $sendAt->toDayDateTimeString()])]);

        return to_route('admin.broadcasts.show', $broadcast);
    }

    public function show(Request $request, Broadcast $broadcast): Response
    {
        $this->authorize('viewPlatform', Broadcast::class);

        abort_unless($broadcast->isPlatform(), 404);

        return Inertia::render('admin/broadcasts/show', $this->broadcastPage($request, $broadcast));
    }

    public function cancel(Broadcast $broadcast, CancelBroadcast $cancel): RedirectResponse
    {
        $this->authorize('viewPlatform', Broadcast::class);

        abort_unless($broadcast->isPlatform(), 404);

        if (! $cancel->handle($broadcast)) {
            throw ValidationException::withMessages(['broadcast' => __('This broadcast already started, so it can no longer be cancelled.')]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Broadcast cancelled.')]);

        return back();
    }
}
