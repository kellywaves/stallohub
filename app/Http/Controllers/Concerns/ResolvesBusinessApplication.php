<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Actions\StartBusinessApplication;
use App\Actions\SwitchCurrentBusiness;
use App\Models\Business;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Finds the signed-in merchant's own open application and makes it the business they work in.
 */
trait ResolvesBusinessApplication
{
    /**
     * @throws HttpResponseException redirecting to the start page when there is no open application.
     */
    protected function application(User $user): Business
    {
        $business = StartBusinessApplication::openApplicationFor($user);

        if (! $business instanceof Business) {
            throw new HttpResponseException(to_route('onboarding.show'));
        }

        if (getPermissionsTeamId() !== $business->id) {
            app(SwitchCurrentBusiness::class)->handle($user, $business);
        }

        return $business;
    }

    /**
     * Steps can only be changed while the application is not with the reviewers.
     *
     * @throws HttpResponseException redirecting to the review page otherwise.
     */
    protected function editableApplication(User $user): Business
    {
        $business = $this->application($user);

        if (! $business->status->isEditableApplication()) {
            throw new HttpResponseException(to_route('onboarding.review'));
        }

        return $business;
    }

    /**
     * @return array{status: string, status_label: string, review_note: string|null, name: string}
     */
    protected function applicationSummary(Business $business): array
    {
        return [
            'name' => $business->name,
            'status' => $business->status->value,
            'status_label' => $business->status->label(),
            'review_note' => $business->review_note,
        ];
    }
}
