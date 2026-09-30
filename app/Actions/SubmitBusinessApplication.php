<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Exceptions\InvalidApplicationTransition;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BusinessApplicationReceived;
use App\Notifications\BusinessApplicationSubmitted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Sends a finished application to the super-admins for review.
 */
final readonly class SubmitBusinessApplication
{
    public function __construct(
        private BusinessApplicationChecklist $checklist,
        private WithinBusinessScope $withinBusiness,
    ) {
        //
    }

    /**
     * @throws InvalidApplicationTransition when the application is not editable or not complete.
     */
    public function handle(Business $business): Business
    {
        throw_unless(
            $business->status->isEditableApplication(),
            InvalidApplicationTransition::class,
            __('This application has already been submitted.'),
        );

        throw_unless(
            $this->checklist->handle($business)['complete'],
            InvalidApplicationTransition::class,
            __('Finish every step before submitting your application.'),
        );

        DB::transaction(fn () => $business->update([
            'status' => BusinessStatus::UnderReview,
            'submitted_at' => now(),
            'review_note' => null,
        ]));

        $admins = $this->withinBusiness->handle(null, fn () => User::role(Role::SUPER_ADMIN)->get());
        Notification::send($admins, new BusinessApplicationSubmitted($business));
        $business->creator?->notify(new BusinessApplicationReceived($business));

        return $business;
    }
}
