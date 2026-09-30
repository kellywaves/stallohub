<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Exceptions\InvalidApplicationTransition;
use App\Models\Business;
use App\Models\User;
use App\Notifications\BusinessApplicationReviewed;
use Illuminate\Support\Facades\DB;

/**
 * A super-admin's decision on an application under review: approve it (it goes live), send it back
 * with changes to make, or reject it for good. The merchant is emailed either way.
 */
final readonly class ReviewBusinessApplication
{
    /**
     * @param  BusinessStatus::Active|BusinessStatus::ChangesRequested|BusinessStatus::Rejected  $decision
     *
     * @throws InvalidApplicationTransition when the business is not waiting for review.
     */
    public function handle(Business $business, User $admin, BusinessStatus $decision, ?string $note = null): Business
    {
        throw_unless(
            in_array($decision, [BusinessStatus::Active, BusinessStatus::ChangesRequested, BusinessStatus::Rejected], true),
            InvalidApplicationTransition::class,
            __('That is not a review decision.'),
        );

        DB::transaction(function () use ($business, $admin, $decision, $note): void {
            Business::query()->whereKey($business->id)->lockForUpdate()->first();
            $business->refresh();

            throw_unless(
                $business->status === BusinessStatus::UnderReview,
                InvalidApplicationTransition::class,
                __('Only applications under review can be reviewed.'),
            );

            $business->update([
                'status' => $decision,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
                'review_note' => $note,
            ]);
        });

        $business->creator?->notify(new BusinessApplicationReviewed($business));

        return $business;
    }
}
