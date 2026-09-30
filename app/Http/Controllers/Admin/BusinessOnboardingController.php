<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\OnboardBusiness;
use App\Enums\BusinessStatus;
use App\Enums\BusinessType;
use App\Http\Controllers\Controller;
use App\Http\Requests\OnboardBusinessRequest;
use App\Models\Business;
use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class BusinessOnboardingController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Business::class);

        $query = Business::query()
            ->withCount('members')
            ->with(['invitations' => fn (HasMany $query): HasMany => $query->pending()->where('role', Role::BUSINESS_OWNER)]);

        $this->applySearch($query, $request, [
            'columns' => ['name', 'email', 'city'],
        ]);

        $businesses = $query->latest()
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        return Inertia::render('admin/businesses/index', [
            'businesses' => $businesses,
            'filters' => $request->only(['search', 'per_page']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Business::class);

        return Inertia::render('admin/businesses/create', [
            'businessTypes' => BusinessType::options(),
        ]);
    }

    public function store(OnboardBusinessRequest $request, OnboardBusiness $onboardBusiness): RedirectResponse
    {
        $business = $onboardBusiness->handle($request->businessDetails(), $request->owner(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business created. The owner has been invited.')]);

        return to_route('admin.businesses.show', $business);
    }

    public function show(Business $business): Response
    {
        $this->authorize('view', $business);

        $business->load([
            'members:id,name,email',
            'invitations' => fn (HasMany $query): HasMany => $query->with('inviter:id,name')->latest(),
        ]);

        return Inertia::render('admin/businesses/show', [
            'business' => [
                ...$business->only(['id', 'name', 'slug', 'email', 'phone', 'address', 'city', 'region', 'country', 'currency', 'created_at']),
                'type' => $business->type?->label(),
                'status' => $business->status->value,
                'status_label' => $business->status->label(),
                'is_pending' => $business->status === BusinessStatus::Pending,
                'members' => $business->members,
            ],
            'invitations' => $business->invitations->map(fn ($invitation): array => [
                ...$invitation->only(['id', 'name', 'email', 'phone', 'role', 'expires_at', 'accepted_at', 'revoked_at', 'created_at']),
                'is_pending' => $invitation->isPending(),
                'inviter' => $invitation->inviter?->name,
            ]),
        ]);
    }
}
