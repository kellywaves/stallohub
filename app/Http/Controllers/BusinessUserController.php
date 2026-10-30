<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\ChangeBusinessMemberRole;
use App\Actions\RemoveBusinessMember;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Requests\UpdateBusinessUserRequest;
use App\Models\BusinessInvitation;
use App\Models\BusinessUser;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The members of the business the user is currently working in.
 */
final class BusinessUserController extends Controller
{
    use ResolvesCurrentBusiness;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', BusinessUser::class);

        $business = $this->currentBusiness();
        $user = $request->user();

        $members = BusinessUser::query()
            ->whereBelongsTo($business)
            ->with('user.roles')
            ->oldest()
            ->get()
            ->map(fn (BusinessUser $membership): array => [
                'id' => $membership->id,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'phone' => $membership->user->phone,
                'roles' => $membership->user->roles->pluck('name')->values(),
                'is_you' => $membership->user_id === $user->id,
                'joined_at' => $membership->created_at?->toIso8601String(),
                'can_update' => $user->can('update', $membership),
                'can_remove' => $user->can('delete', $membership),
            ]);

        $invitations = $business->invitations()
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->latest()
            ->get()
            ->map(fn (BusinessInvitation $invitation): array => [
                ...$invitation->only(['id', 'name', 'email', 'phone', 'role']),
                'expires_at' => $invitation->expires_at->toIso8601String(),
                'is_expired' => ! $invitation->isPending(),
            ]);

        return Inertia::render('team/index', [
            'business' => $business->only(['id', 'name']),
            'members' => $members,
            'invitations' => $invitations,
            'assignableRoles' => Role::assignableInBusiness(),
        ]);
    }

    public function update(UpdateBusinessUserRequest $request, BusinessUser $membership, ChangeBusinessMemberRole $changeRole): RedirectResponse
    {
        $this->ensureInCurrentBusiness($membership);

        $changeRole->handle($membership->business, $membership->user, $request->string('role')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        return back();
    }

    public function destroy(BusinessUser $membership, RemoveBusinessMember $removeMember): RedirectResponse
    {
        $this->ensureInCurrentBusiness($membership);
        $this->authorize('delete', $membership);

        $removeMember->handle($membership->business, $membership->user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member removed.')]);

        return back();
    }

    /**
     * Memberships of other businesses answer 404 so their existence is not revealed.
     */
    private function ensureInCurrentBusiness(BusinessUser $membership): void
    {
        abort_unless($membership->business_id === $this->currentBusiness()->id, 404);
    }
}
