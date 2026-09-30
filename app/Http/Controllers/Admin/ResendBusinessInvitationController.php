<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\SendBusinessInvitation;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessInvitation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class ResendBusinessInvitationController extends Controller
{
    /**
     * Expired invitations may be resent, but accepted or revoked ones are final.
     */
    public function __invoke(Business $business, BusinessInvitation $invitation, SendBusinessInvitation $sendInvitation): RedirectResponse
    {
        $this->authorize('update', $business);

        abort_unless($invitation->isOpen(), 409, __('This invitation is no longer active.'));

        $sendInvitation->handle($invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation resent.')]);

        return back();
    }
}
