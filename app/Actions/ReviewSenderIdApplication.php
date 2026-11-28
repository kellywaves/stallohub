<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SenderIdStatus;
use App\Models\SenderIdApplication;
use App\Models\User;
use App\Notifications\SenderIdReviewed;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Approves or rejects a pending sender name. Approving retires the business's previous name, so
 * only one is ever in use, and is refused when another business got the same name approved
 * first. The business is texted the outcome either way.
 */
final readonly class ReviewSenderIdApplication
{
    public function __construct(private TextBusiness $textBusiness)
    {
        //
    }

    /**
     * @throws ValidationException
     */
    public function handle(SenderIdApplication $application, User $reviewer, bool $approve, ?string $note = null): void
    {
        DB::transaction(function () use ($application, $reviewer, $approve, $note): void {
            $application = SenderIdApplication::query()->lockForUpdate()->findOrFail($application->id);

            if ($application->status !== SenderIdStatus::Pending) {
                throw ValidationException::withMessages(['decision' => __('This application was already reviewed.')]);
            }

            if ($approve && SenderIdApplication::isTakenByAnotherBusiness($application->sender_id, $application->business_id)) {
                throw ValidationException::withMessages(['decision' => __('Another business already uses this sender ID.')]);
            }

            if ($approve) {
                SenderIdApplication::query()
                    ->where('business_id', $application->business_id)
                    ->where('status', SenderIdStatus::Approved)
                    ->update(['status' => SenderIdStatus::Retired]);
            }

            $application->update([
                'status' => $approve ? SenderIdStatus::Approved : SenderIdStatus::Rejected,
                'review_note' => $note,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
        });

        $application->refresh();

        $this->textBusiness->handle($application->business, new SenderIdReviewed($application));
    }
}
