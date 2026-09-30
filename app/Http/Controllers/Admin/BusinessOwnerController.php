<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeBusinessOwnerInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeBusinessOwnerRequest;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class BusinessOwnerController extends Controller
{
    /**
     * Revoke the pending owner invitation and invite someone else instead.
     */
    public function update(ChangeBusinessOwnerRequest $request, Business $business, ChangeBusinessOwnerInvitation $changeOwner): RedirectResponse
    {
        $changeOwner->handle($business, $request->owner(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('New owner invited.')]);

        return back();
    }
}
