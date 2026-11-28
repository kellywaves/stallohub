<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\BusinessApplicationChecklist;
use App\Actions\OnboardBusiness;
use App\Actions\UpdateBusiness;
use App\Enums\BusinessStatus;
use App\Enums\BusinessType;
use App\Enums\SubscriptionPaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\OnboardBusinessRequest;
use App\Http\Requests\UpdateBusinessRequest;
use App\Models\Business;
use App\Models\Role;
use App\Models\SmsCreditTransaction;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $awaitingReview = Business::query()->where('status', BusinessStatus::UnderReview)->count();

        $status = BusinessStatus::tryFrom($request->string('status')->toString());

        if ($status !== null) {
            $query->where('status', $status);

            if ($status === BusinessStatus::UnderReview) {
                $query->reorder()->oldest('submitted_at');
            }
        }

        $businesses = $query->latest()
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        $owners = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->join('users', 'users.id', '=', 'model_has_roles.model_uuid')
            ->whereIn('model_has_roles.business_id', $businesses->getCollection()->modelKeys())
            ->where('model_has_roles.model_type', User::class)
            ->where('roles.name', Role::BUSINESS_OWNER)
            ->whereNull('users.deleted_at')
            ->orderBy('users.name')
            ->get([
                'model_has_roles.business_id',
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                'users.status',
            ])
            ->unique('business_id')
            ->keyBy('business_id');

        $superAdminIds = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->whereNull('model_has_roles.business_id')
            ->where('model_has_roles.model_type', User::class)
            ->where('roles.name', Role::SUPER_ADMIN)
            ->pluck('model_has_roles.model_uuid');

        $actor = $request->user();
        $businesses->getCollection()->each(function (Business $business) use ($owners, $actor, $superAdminIds): void {
            $owner = $owners->get($business->id);

            $business->setAttribute('owner', $owner === null ? null : [
                'id' => $owner->id,
                'name' => $owner->name,
                'email' => $owner->email,
                'phone' => $owner->phone,
                'can_be_impersonated' => $actor instanceof User
                    && $actor->canImpersonate()
                    && $actor->id !== $owner->id
                    && ! $superAdminIds->contains($owner->id),
            ]);
        });

        return Inertia::render('admin/businesses/index', [
            'businesses' => $businesses,
            'filters' => $request->only(['search', 'per_page', 'status']),
            'awaitingReview' => $awaitingReview,
            'statusOptions' => collect(BusinessStatus::cases())->map(fn (BusinessStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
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
        $business = $onboardBusiness->handle(
            $request->businessDetails(),
            $request->owner(),
            $request->user(),
            $request->file('logo'),
            $request->file('cover'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business created. The owner has been invited.')]);

        return to_route('admin.businesses.show', $business);
    }

    public function edit(Business $business): Response
    {
        $this->authorize('view', $business);
        $this->authorize('update', $business);

        return Inertia::render('admin/businesses/edit', [
            'business' => $business->editableDetails(),
            'businessTypes' => BusinessType::options(),
        ]);
    }

    public function update(UpdateBusinessRequest $request, Business $business, UpdateBusiness $updateBusiness): RedirectResponse
    {
        $this->authorize('view', $business);

        $updateBusiness->handle(
            $business,
            $request->businessAttributes(),
            $request->file('logo'),
            $request->boolean('remove_logo'),
            $request->file('cover'),
            $request->boolean('remove_cover'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business updated.')]);

        return to_route('admin.businesses.show', $business);
    }

    public function show(Business $business, BusinessApplicationChecklist $checklist): Response
    {
        $this->authorize('view', $business);

        $business->load([
            'creator:id,name,email,phone',
            'reviewer:id,name',
            'members:id,name,email,phone',
            'invitations' => fn (HasMany $query): HasMany => $query->with('inviter:id,name')->latest(),
        ]);

        return Inertia::render('admin/businesses/show', [
            'business' => [
                ...$business->only(['id', 'name', 'slug', 'email', 'phone', 'address', 'city', 'region', 'country', 'currency', 'created_at']),
                'type' => $business->type?->label(),
                'status' => $business->status->value,
                'status_label' => $business->status->label(),
                'is_pending' => $business->status === BusinessStatus::Pending,
                'logo_url' => $business->logoUrl('thumb') ?: null,
                'cover_url' => $business->coverUrl('banner') ?: null,
                'members' => $business->members,
                'description' => $business->description,
                'store_url' => route('storefront.show', $business),
            ],
            'application' => $business->creator === null ? null : [
                'applicant' => $business->creator->only(['name', 'email', 'phone']),
                'submitted_at' => $business->submitted_at?->toIso8601String(),
                'reviewed_at' => $business->reviewed_at?->toIso8601String(),
                'reviewer' => $business->reviewer?->name,
                'review_note' => $business->review_note,
                'can_review' => $business->status === BusinessStatus::UnderReview,
                'checklist' => $checklist->handle($business),
                'payout' => $business->payout_bank_name === null ? null : [
                    'bank_name' => $business->payout_bank_name,
                    'account_number' => $business->maskedPayoutAccount(),
                    'account_name' => $business->payout_account_name,
                ],
            ],
            'subscription' => in_array($business->status, [BusinessStatus::Rejected, BusinessStatus::Inactive], true) && $business->subscription_paid_until === null ? null : [
                'paid_until' => $business->subscription_paid_until?->toDateString(),
                'grace_ends_on' => $business->subscriptionGraceEndsOn()?->toDateString(),
                'is_overdue' => $business->subscription_paid_until?->lt(today()) ?? false,
                'is_paused' => $business->status === BusinessStatus::Paused,
                'monthly_fee' => config('app.subscription.monthly_fee'),
                'currency' => config('app.subscription.currency'),
                'methods' => SubscriptionPaymentMethod::options(),
                'payments' => $business->subscriptionPayments()->with('recorder:id,name')->latest()->limit(12)->get()
                    ->map(fn (SubscriptionPayment $payment): array => [
                        'id' => $payment->id,
                        'receipt_number' => $payment->receiptNumber(),
                        'amount' => $payment->amount,
                        'currency' => $payment->currency,
                        'months' => $payment->months,
                        'covers_from' => $payment->covers_from?->toDateString(),
                        'covers_until' => $payment->covers_until?->toDateString(),
                        'method' => $payment->method->label(),
                        'reference' => $payment->reference,
                        'note' => $payment->note,
                        'paid_on' => $payment->paid_on->toDateString(),
                        'recorder' => $payment->recorder?->name,
                    ]),
            ],
            'smsCredits' => [
                'balance' => $business->sms_credits,
                'credit_price' => (string) config('services.sms.credit_price'),
                'transactions' => $business->smsCreditTransactions()->with('creator:id,name')->latest()->limit(12)->get()
                    ->map(fn (SmsCreditTransaction $transaction): array => [
                        'id' => $transaction->id,
                        'credits' => $transaction->credits,
                        'balance_after' => $transaction->balance_after,
                        'reason' => $transaction->reason->label(),
                        'amount_paid' => $transaction->amount_paid,
                        'reference' => $transaction->reference,
                        'note' => $transaction->note,
                        'created_at' => $transaction->created_at?->toIso8601String(),
                        'creator' => $transaction->creator?->name,
                    ]),
            ],
            'invitations' => $business->invitations->map(fn ($invitation): array => [
                ...$invitation->only(['id', 'name', 'email', 'phone', 'role', 'expires_at', 'accepted_at', 'revoked_at', 'created_at']),
                'is_pending' => $invitation->isPending(),
                'inviter' => $invitation->inviter?->name,
            ]),
        ]);
    }
}
