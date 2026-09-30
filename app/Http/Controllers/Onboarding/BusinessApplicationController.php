<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\BusinessApplicationChecklist;
use App\Actions\StartBusinessApplication;
use App\Enums\BusinessStatus;
use App\Enums\BusinessType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\StartBusinessApplicationRequest;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The entry to self-onboarding: start an application, or pick up where the merchant left off.
 */
final class BusinessApplicationController extends Controller
{
    public function show(Request $request, BusinessApplicationChecklist $checklist): Response|RedirectResponse
    {
        $user = $request->user();
        $application = StartBusinessApplication::openApplicationFor($user);

        if ($application instanceof Business) {
            if (! $application->status->isEditableApplication()) {
                return to_route('onboarding.review');
            }

            $done = $checklist->handle($application);

            return to_route(match (false) {
                $done['details'] => 'onboarding.details.edit',
                $done['store'] => 'onboarding.storefront.edit',
                $done['payment'] => 'onboarding.payment.edit',
                default => 'onboarding.review',
            });
        }

        $rejected = Business::query()
            ->where('created_by', $user->id)
            ->where('status', BusinessStatus::Rejected)
            ->latest('reviewed_at')
            ->first(['name', 'review_note']);

        return Inertia::render('onboarding/start', [
            'businessTypes' => BusinessType::options(),
            'rejected' => $rejected?->only(['name', 'review_note']),
        ]);
    }

    public function store(StartBusinessApplicationRequest $request, StartBusinessApplication $startApplication): RedirectResponse
    {
        $startApplication->handle($request->user(), $request->validated());

        return to_route('onboarding.details.edit');
    }
}
