<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BusinessInvitation;

final readonly class RevokeBusinessInvitation
{
    public function handle(BusinessInvitation $invitation): void
    {
        $invitation->update(['revoked_at' => now()]);
    }
}
