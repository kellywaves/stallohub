<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\AcceptBusinessInvitation;
use App\Actions\RegisterUserFromInvitation;
use App\Http\Controllers\Concerns\RedirectsAfterJoiningBusiness;
use App\Http\Requests\RegisterFromInvitationRequest;
use App\Models\BusinessInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

final class InvitationRegistrationController extends Controller
{
    use RedirectsAfterJoiningBusiness;

    public function store(
        RegisterFromInvitationRequest $request,
        string $token,
        RegisterUserFromInvitation $registerUser,
        AcceptBusinessInvitation $acceptInvitation,
    ): RedirectResponse {
        $invitation = BusinessInvitation::findByPlainToken($token);

        abort_if($invitation === null, 404);

        $reason = $acceptInvitation->refusalReason($invitation);

        abort_if($reason !== null, 403, $reason ?? '');

        if (User::query()->whereRaw('lower(email) = ?', [mb_strtolower($invitation->email)])->exists()) {
            return redirect()->guest(route('login'));
        }

        $user = $registerUser->handle(
            $invitation,
            $request->string('name')->toString(),
            $request->string('password')->toString(),
        );

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectAfterJoining($invitation);
    }
}
