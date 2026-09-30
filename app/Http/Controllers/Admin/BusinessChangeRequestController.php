<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\ReviewBusinessApplication;
use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewBusinessApplicationRequest;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class BusinessChangeRequestController extends Controller
{
    public function store(ReviewBusinessApplicationRequest $request, Business $business, ReviewBusinessApplication $review): RedirectResponse
    {
        $review->handle($business, $request->user(), BusinessStatus::ChangesRequested, $request->string('note')->trim()->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Changes requested. The owner has been emailed your note.')]);

        return to_route('admin.businesses.show', $business);
    }
}
