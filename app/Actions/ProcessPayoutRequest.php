<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\PayoutRequestStatus;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Notifications\PayoutRequestProcessed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * A super-admin records the outcome of a payout request after sending the money (with the
 * transfer reference) or deciding not to (with the reason). A request is settled once only.
 */
final readonly class ProcessPayoutRequest
{
    public function __construct(private ListBusinessOwners $owners)
    {
        //
    }

    /**
     * @throws ValidationException when the request was already settled.
     */
    public function handle(PayoutRequest $payoutRequest, User $admin, PayoutRequestStatus $outcome, ?string $reference, ?string $note): PayoutRequest
    {
        $payoutRequest = DB::transaction(function () use ($payoutRequest, $admin, $outcome, $reference, $note): PayoutRequest {
            $payoutRequest = PayoutRequest::query()->lockForUpdate()->findOrFail($payoutRequest->id);

            if ($payoutRequest->status !== PayoutRequestStatus::Pending || $outcome === PayoutRequestStatus::Pending) {
                throw ValidationException::withMessages(['status' => __('This payout request has already been settled.')]);
            }

            $payoutRequest->update([
                'status' => $outcome,
                'reference' => $outcome === PayoutRequestStatus::Paid ? $reference : null,
                'note' => $note,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);

            return $payoutRequest;
        });

        Notification::send($this->owners->handle($payoutRequest->business), new PayoutRequestProcessed($payoutRequest));

        return $payoutRequest;
    }
}
