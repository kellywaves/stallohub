<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\CancelBroadcast;
use App\Http\Controllers\Controller;
use App\Models\Broadcast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

final class BroadcastCancellationController extends Controller
{
    public function store(Broadcast $broadcast, CancelBroadcast $cancel): RedirectResponse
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
