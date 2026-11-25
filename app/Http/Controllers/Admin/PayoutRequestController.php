<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\ProcessPayoutRequest;
use App\Enums\PayoutRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProcessPayoutRequestRequest;
use App\Models\PayoutRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Payout requests from every business. Super-admins send the money outside the app, then record
 * the transfer reference here (or reject the request with a reason).
 */
final class PayoutRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewPlatform', PayoutRequest::class);

        $status = PayoutRequestStatus::tryFrom($request->string('status')->toString()) ?? PayoutRequestStatus::Pending;

        $payoutRequests = PayoutRequest::query()
            ->where('status', $status)
            ->with(['business:id,name,slug', 'requester:id,name,phone'])
            ->oldest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (PayoutRequest $payoutRequest): array => [
                ...$payoutRequest->toListItem(),
                'provider_name' => $payoutRequest->provider_name,
                'payout_method' => $payoutRequest->payout_method->label(),
                'account_number' => $payoutRequest->account_number,
                'business' => $payoutRequest->business->only(['id', 'name', 'slug']),
                'requested_by' => $payoutRequest->requester?->only(['name', 'phone']),
            ]);

        return Inertia::render('admin/payout-requests/index', [
            'payoutRequests' => $payoutRequests,
            'status' => $status->value,
            'statuses' => array_map(fn (PayoutRequestStatus $option): array => ['value' => $option->value, 'label' => $option->label()], PayoutRequestStatus::cases()),
            'pendingCount' => PayoutRequest::query()->where('status', PayoutRequestStatus::Pending)->count(),
        ]);
    }

    public function update(ProcessPayoutRequestRequest $request, PayoutRequest $payoutRequest, ProcessPayoutRequest $process): RedirectResponse
    {
        $process->handle(
            $payoutRequest,
            $request->user(),
            $request->outcome(),
            $request->filled('reference') ? $request->string('reference')->trim()->toString() : null,
            $request->filled('note') ? $request->string('note')->trim()->toString() : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payout request updated. The business has been told.')]);

        return back();
    }
}
