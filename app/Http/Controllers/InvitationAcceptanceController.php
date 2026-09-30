<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\AcceptBusinessInvitation;
use App\Http\Controllers\Concerns\RedirectsAfterJoiningBusiness;
use App\Models\BusinessInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class InvitationAcceptanceController extends Controller
{
    use RedirectsAfterJoiningBusiness;

    public function store(Request $request, string $token, AcceptBusinessInvitation $acceptInvitation): RedirectResponse
    {
        $invitation = BusinessInvitation::findByPlainToken($token);

        abort_if($invitation === null, 404);

        $acceptInvitation->handle($invitation, $request->user());

        return $this->redirectAfterJoining($invitation);
    }
}
