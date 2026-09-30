<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\AcceptBusinessInvitation;
use App\Http\Controllers\Concerns\RedirectsAfterJoiningBusiness;
use App\Models\BusinessInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Accepts from the dashboard banner, which only knows the invitation id, not the emailed token.
 */
final class PendingInvitationAcceptanceController extends Controller
{
    use RedirectsAfterJoiningBusiness;

    public function store(Request $request, BusinessInvitation $invitation, AcceptBusinessInvitation $acceptInvitation): RedirectResponse
    {
        $acceptInvitation->handle($invitation, $request->user());

        return $this->redirectAfterJoining($invitation);
    }
}
