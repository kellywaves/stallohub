<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Broadcast;
use App\Models\User;
use Illuminate\Auth\Access\Response;

final class BroadcastPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('broadcasts:view');
    }

    public function view(User $user, Broadcast $broadcast): Response
    {
        return $this->withinCurrentBusiness($broadcast, $user->can('broadcasts:view'));
    }

    public function create(User $user): bool
    {
        return $user->can('broadcasts:send');
    }

    public function cancel(User $user, Broadcast $broadcast): Response
    {
        return $this->withinCurrentBusiness($broadcast, $user->can('broadcasts:send'));
    }

    /**
     * StalloHub's own broadcasts to businesses are for super-admins only; they pass through Gate::before.
     */
    public function viewPlatform(User $user): bool
    {
        return false;
    }

    /**
     * Another business's broadcast (or one from StalloHub) answers 404 so its existence is not revealed.
     */
    private function withinCurrentBusiness(Broadcast $broadcast, bool $allowed): Response
    {
        if ($broadcast->business_id === null || $broadcast->business_id !== getPermissionsTeamId()) {
            return Response::denyAsNotFound();
        }

        return $allowed ? Response::allow() : Response::deny();
    }
}
