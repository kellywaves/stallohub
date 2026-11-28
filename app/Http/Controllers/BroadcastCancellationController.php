<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CancelBroadcast;
use App\Models\Broadcast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

final class BroadcastCancellationController extends Controller
{
    public function store(Broadcast $broadcast, CancelBroadcast $cancel): RedirectResponse
    {
        $this->authorize('cancel', $broadcast);

        if (! $cancel->handle($broadcast)) {
            throw ValidationException::withMessages(['broadcast' => __('This broadcast already started, so it can no longer be cancelled.')]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Broadcast cancelled. Nothing was charged.')]);

        return back();
    }
}
