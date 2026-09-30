<?php

declare(strict_types=1);

namespace App\Http\Controllers\Onboarding;

use App\Actions\BusinessApplicationChecklist;
use App\Actions\SubmitBusinessApplication;
use App\Http\Controllers\Concerns\ResolvesBusinessApplication;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The last step: check everything and send the application to the review team.
 */
final class ApplicationSubmissionController extends Controller
{
    use ResolvesBusinessApplication;

    public function create(Request $request, BusinessApplicationChecklist $checklist): Response
    {
        $business = $this->application($request->user());

        return Inertia::render('onboarding/review', [
            'application' => [
                ...$this->applicationSummary($business),
                'submitted_at' => $business->submitted_at?->toIso8601String(),
                'is_editable' => $business->status->isEditableApplication(),
            ],
            'business' => [
                ...$business->only(['name', 'email', 'phone', 'address', 'city', 'currency', 'description', 'slug']),
                'type' => $business->type?->label(),
                'store_url' => url('/s/'.$business->slug),
                'logo_url' => $business->logoUrl('thumb') ?: null,
                'cover_url' => $business->coverUrl('banner') ?: null,
                'payout' => $business->payout_bank_name === null ? null : [
                    'bank_name' => $business->payout_bank_name,
                    'account_number' => $business->maskedPayoutAccount(),
                    'account_name' => $business->payout_account_name,
                ],
            ],
            'checklist' => $checklist->handle($business),
        ]);
    }

    public function store(Request $request, SubmitBusinessApplication $submitApplication): RedirectResponse
    {
        $submitApplication->handle($this->editableApplication($request->user()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Application submitted! We will email you once it is reviewed.')]);

        return to_route('onboarding.review');
    }
}
