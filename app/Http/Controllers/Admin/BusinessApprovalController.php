<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\ReviewBusinessApplication;
use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

final class BusinessApprovalController extends Controller
{
    public function store(Request $request, Business $business, ReviewBusinessApplication $review): RedirectResponse
    {
        $this->authorize('create', Business::class);

        $review->handle($business, $request->user(), BusinessStatus::Active);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business approved. Its store is now live and the owner has been emailed.')]);

        return to_route('admin.businesses.show', $business);
    }
}
