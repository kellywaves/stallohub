<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\ApplyForSenderId;
use App\Enums\SenderIdStatus;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSenderIdApplicationRequest;
use App\Models\SenderIdApplication;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where a business asks to text its customers under its own name instead of "StalloHub".
 */
final class SenderIdController extends Controller
{
    use ResolvesCurrentBusiness;

    public function edit(): Response
    {
        $this->authorize('business:update');

        $business = $this->currentBusiness();

        return Inertia::render('settings/sender-id', [
            'approvedSenderId' => $business->approvedSenderId(),
            'defaultSenderId' => (string) config('services.arkesel.sender_id'),
            'businessName' => $business->name,
            'applications' => $business->senderIdApplications()->latest()->limit(10)->get()
                ->map(fn (SenderIdApplication $application): array => [
                    'id' => $application->id,
                    'sender_id' => $application->sender_id,
                    'status' => $application->status->value,
                    'status_label' => $application->status->label(),
                    'review_note' => $application->review_note,
                    'created_at' => $application->created_at?->toIso8601String(),
                ]),
            'hasPending' => $business->senderIdApplications()->where('status', SenderIdStatus::Pending)->exists(),
        ]);
    }

    public function store(StoreSenderIdApplicationRequest $request, ApplyForSenderId $apply): RedirectResponse
    {
        $apply->handle(
            $this->currentBusiness(),
            $request->user(),
            $request->string('sender_id')->trim()->toString(),
            $request->string('purpose')->trim()->toString(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sent for review. We will text you when it is approved.')]);

        return to_route('sender-id.edit');
    }
}
