<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\SendBusinessInvitation;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Models\BusinessInvitation;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

final class ResendTeamInvitationController extends Controller implements HasMiddleware
{
    use ResolvesCurrentBusiness;

    public function __invoke(BusinessInvitation $invitation, SendBusinessInvitation $sendInvitation): RedirectResponse
    {
        abort_unless($invitation->business_id === $this->currentBusiness()->id, 404);
        abort_unless($invitation->isOpen(), 409, __('This invitation is no longer active.'));

        try {
            $sendInvitation->handle($invitation);
        } catch (ThrottleRequestsException) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Please wait before resending this invitation.')]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation resent.')]);

        return back();
    }

    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:members:invite'),
        ];
    }
}
