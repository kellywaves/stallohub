<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\BusinessInvitation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

trait RedirectsAfterJoiningBusiness
{
    protected function redirectAfterJoining(BusinessInvitation $invitation): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Welcome to :business!', ['business' => $invitation->business->name])]);

        return to_route('dashboard');
    }
}
