<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\InviteBusinessMember;
use App\Actions\RevokeBusinessInvitation;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Requests\StoreTeamInvitationRequest;
use App\Models\BusinessInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

/**
 * Invitations a business sends to its own staff.
 */
final class TeamInvitationController extends Controller implements HasMiddleware
{
    use ResolvesCurrentBusiness;

    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:members:invite'),
        ];
    }

    public function store(StoreTeamInvitationRequest $request, InviteBusinessMember $inviteMember): RedirectResponse
    {
        $inviteMember->handle(
            $this->currentBusiness(),
            $request->invitee(),
            $request->string('role')->toString(),
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent.')]);

        return back();
    }

    public function destroy(BusinessInvitation $invitation, RevokeBusinessInvitation $revokeInvitation): RedirectResponse
    {
        abort_unless($invitation->business_id === $this->currentBusiness()->id, 404);
        abort_unless($invitation->isOpen(), 409, __('This invitation is no longer active.'));

        $revokeInvitation->handle($invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation revoked.')]);

        return back();
    }
}
