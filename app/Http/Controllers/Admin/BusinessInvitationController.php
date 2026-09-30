<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\RevokeBusinessInvitation;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessInvitation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class BusinessInvitationController extends Controller
{
    /**
     * Revoke the invitation so its link stops working.
     */
    public function destroy(Business $business, BusinessInvitation $invitation, RevokeBusinessInvitation $revokeInvitation): RedirectResponse
    {
        $this->authorize('update', $business);

        abort_unless($invitation->isOpen(), 409, __('This invitation is no longer active.'));

        $revokeInvitation->handle($invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation revoked.')]);

        return back();
    }
}
