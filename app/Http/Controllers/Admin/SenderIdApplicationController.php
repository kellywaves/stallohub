<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\ReviewSenderIdApplication;
use App\Enums\SenderIdStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewSenderIdApplicationRequest;
use App\Models\SenderIdApplication;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Super-admins review the sender names businesses asked for, after registering them with Arkesel.
 */
final class SenderIdApplicationController extends Controller
{
    public function index(): Response
    {
        $this->authorize('review', SenderIdApplication::class);

        return Inertia::render('admin/sender-ids/index', [
            'applications' => SenderIdApplication::query()
                ->with(['business:id,name,slug', 'requester:id,name,phone', 'reviewer:id,name'])
                ->pendingFirst()
                ->paginate(20)
                ->through(fn (SenderIdApplication $application): array => [
                    'id' => $application->id,
                    'sender_id' => $application->sender_id,
                    'purpose' => $application->purpose,
                    'status' => $application->status->value,
                    'status_label' => $application->status->label(),
                    'review_note' => $application->review_note,
                    'business' => $application->business->name,
                    'business_slug' => $application->business->slug,
                    'requested_by' => $application->requester?->only(['name', 'phone']),
                    'reviewed_by' => $application->reviewer?->name,
                    'created_at' => $application->created_at?->toIso8601String(),
                ]),
            'pendingCount' => SenderIdApplication::query()->where('status', SenderIdStatus::Pending)->count(),
        ]);
    }

    public function update(ReviewSenderIdApplicationRequest $request, SenderIdApplication $senderIdApplication, ReviewSenderIdApplication $review): RedirectResponse
    {
        $review->handle($senderIdApplication, $request->user(), $request->approves(), $request->note());

        Inertia::flash('toast', ['type' => 'success', 'message' => $request->approves()
            ? __(':name is approved. The business has been texted.', ['name' => $senderIdApplication->sender_id])
            : __('Rejected. The business has been texted the reason.')]);

        return back();
    }
}
