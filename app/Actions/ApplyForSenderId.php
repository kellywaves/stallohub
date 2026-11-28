<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SenderIdStatus;
use App\Models\Business;
use App\Models\SenderIdApplication;
use App\Models\User;

/**
 * Records a business's request for its own SMS sender name, for StalloHub to register with
 * Arkesel and then review. Callers validate the name, and that nothing is already waiting.
 */
final readonly class ApplyForSenderId
{
    public function handle(Business $business, User $by, string $senderId, string $purpose): SenderIdApplication
    {
        return $business->senderIdApplications()->create([
            'sender_id' => $senderId,
            'purpose' => $purpose,
            'status' => SenderIdStatus::Pending,
            'requested_by' => $by->id,
        ]);
    }
}
