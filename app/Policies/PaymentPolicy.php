<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Permissions are checked in the business the user is currently working in. Super-admins pass
 * every check through Gate::before, which is also what opens the platform-wide pages.
 */
final class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payments:view');
    }

    public function view(User $user, Payment $payment): Response
    {
        return $this->withinCurrentBusiness($payment, $user->can('payments:view'));
    }

    /**
     * Refunds are sent by StalloHub outside the app, so only super-admins record them.
     */
    public function markRefunded(User $user, Payment $payment): bool
    {
        return false;
    }

    /**
     * Every business's payments and the raw webhook log are for super-admins only.
     */
    public function viewPlatform(User $user): bool
    {
        return false;
    }

    /**
     * Another business's payment answers 404 so its existence is not revealed.
     */
    private function withinCurrentBusiness(Payment $payment, bool $allowed): Response
    {
        if ($payment->business_id !== getPermissionsTeamId()) {
            return Response::denyAsNotFound();
        }

        return $allowed ? Response::allow() : Response::deny();
    }
}
