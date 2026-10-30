<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\AcceptBusinessInvitation;
use App\Models\BusinessInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

final class BusinessInvitationController extends Controller
{
    /**
     * Sends the visitor to the right next step: activate a new account, log in, or accept.
     */
    public function show(Request $request, string $token, AcceptBusinessInvitation $acceptInvitation): Response|RedirectResponse
    {
        $invitation = BusinessInvitation::findByPlainToken($token);

        if ($invitation === null) {
            return $this->invalid(__('This invitation link is invalid. Check that you opened the full link from the message.'));
        }

        $user = $request->user();

        if ($user instanceof User && $this->onlyNeedsVerifiedPhone($acceptInvitation, $invitation, $user)) {
            $request->session()->put('url.intended', $request->fullUrl());

            return to_route('phone-verification.show');
        }

        $reason = $acceptInvitation->refusalReason($invitation, $user instanceof User ? $user : null);

        if ($reason !== null) {
            return $this->invalid($reason);
        }

        $props = [
            'token' => $token,
            'invitation' => $this->summary($invitation),
        ];

        if ($user instanceof User) {
            return Inertia::render('invitations/accept', $props);
        }

        if ($invitation->inviteeHasAccount()) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('Log in to accept your invitation to :business.', ['business' => $invitation->business->name])]);

            return redirect()->guest(route('login'));
        }

        return Inertia::render('invitations/register', [
            ...$props,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * The invited phone's owner with a usable invitation, held back only by an unverified phone: send them
     * to verify it, then the verification step returns them here through the intended URL.
     */
    private function onlyNeedsVerifiedPhone(AcceptBusinessInvitation $acceptInvitation, BusinessInvitation $invitation, User $user): bool
    {
        return $user->phone_verified_at === null
            && ($acceptInvitation->awaitsPhoneVerification($invitation, $user) || $invitation->isFor($user))
            && $acceptInvitation->refusalReason($invitation) === null;
    }

    private function invalid(string $message): Response
    {
        return Inertia::render('invitations/invalid', ['message' => $message]);
    }

    /**
     * @return array{business: string, role: string, phone: string, email: string|null, name: string|null, expires_at: string}
     */
    private function summary(BusinessInvitation $invitation): array
    {
        return [
            'business' => $invitation->business->name,
            'role' => str($invitation->role)->replace('-', ' ')->title()->toString(),
            'phone' => $invitation->phone,
            'email' => $invitation->email,
            'name' => $invitation->name,
            'expires_at' => $invitation->expires_at->toIso8601String(),
        ];
    }
}
