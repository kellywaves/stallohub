<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\PaymentProvider;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Mirror\Facades\Mirror;

final class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'support' => ['email' => config('app.support_email')],
            // Named in checkout and footer copy; null while online payments are off.
            'paymentProvider' => fn (): ?string => PaymentProvider::active()?->label(),
            'subscriptionTerms' => fn (): array => [
                'fee' => (string) config('app.subscription.monthly_fee'),
                'currency' => config('app.subscription.currency'),
                'grace_days' => (int) config('app.subscription.grace_days'),
                'pay_to_number' => config('app.subscription.pay_to_number'),
                'pay_to_name' => config('app.subscription.pay_to_name'),
            ],
            'auth' => [
                'user' => fn (): ?array => $request->user() === null ? null : [
                    ...$request->user()->toArray(),
                    // 'avatar' => $request->user()->avatarUrl(),
                ],
                'permissions' => $request->user()?->getAllPermissions()->pluck('name')->toArray() ?? [],
                'roles' => $request->user()?->getRoleNames()->toArray() ?? [],
                'is_super_admin' => $request->user()?->isSuperAdmin() ?? false,
                'current_business' => fn (): ?array => $this->currentBusiness(),
            ],
            'impersonation' => fn (): ?array => $this->impersonationData(),
            'pendingInvitations' => fn (): array => $this->pendingInvitations($request->user()),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The business SetCurrentBusiness scoped this request to; null when the user belongs to none.
     *
     * The status drives the review banner shown while a self-onboarded business awaits approval.
     *
     * @return array{id: string, name: string, currency: string|null, status: string, status_label: string, review_note: string|null}|null
     */
    private function currentBusiness(): ?array
    {
        $businessId = getPermissionsTeamId();

        if ($businessId === null) {
            return null;
        }

        $business = Business::query()->whereKey($businessId)->first(['id', 'name', 'currency', 'status', 'review_note']);

        if ($business === null) {
            return null;
        }

        return [
            ...$business->only(['id', 'name', 'currency', 'review_note']),
            'status' => $business->status->value,
            'status_label' => $business->status->label(),
        ];
    }

    /**
     * Share the original account name so the persistent banner stays clear after authentication switches.
     *
     * @return array{impersonator_name: string}|null
     */
    private function impersonationData(): ?array
    {
        if (! Mirror::active()) {
            return null;
        }

        $impersonator = Mirror::impersonator();

        return $impersonator instanceof User
            ? ['impersonator_name' => $impersonator->name]
            : null;
    }

    /**
     * Invitations waiting for the signed-in user, shown as a banner so existing users can accept without the link.
     *
     * @return list<array{id: string, business: string, role: string}>
     */
    private function pendingInvitations(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return BusinessInvitation::query()
            ->pending()
            ->forUser($user)
            ->with('business:id,name')
            ->get()
            ->map(fn (BusinessInvitation $invitation): array => [
                'id' => $invitation->id,
                'business' => $invitation->business->name,
                'role' => str($invitation->role)->replace('-', ' ')->title()->toString(),
            ])
            ->values()
            ->all();
    }
}
