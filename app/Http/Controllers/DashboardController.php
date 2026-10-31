<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Dashboard\BusinessActionQueue;
use App\Actions\Dashboard\BusinessCouponPerformance;
use App\Actions\Dashboard\BusinessCustomerMix;
use App\Actions\Dashboard\BusinessLowStock;
use App\Actions\Dashboard\BusinessOrderPipeline;
use App\Actions\Dashboard\BusinessPayoutSummary;
use App\Actions\Dashboard\BusinessRecentOrders;
use App\Actions\Dashboard\BusinessRevenueSummary;
use App\Actions\Dashboard\BusinessRevenueTrend;
use App\Actions\Dashboard\BusinessTeamActivity;
use App\Actions\Dashboard\BusinessTopProducts;
use App\Actions\Dashboard\PlatformOnboardingQueue;
use App\Actions\Dashboard\PlatformOverview;
use App\Actions\Dashboard\PlatformPaymentHealth;
use App\Actions\Dashboard\PlatformRevenueTrend;
use App\Actions\Dashboard\PlatformTopBusinesses;
use App\Enums\BusinessStatus;
use App\Enums\DashboardRange;
use App\Models\Business;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        PlatformOverview $platformOverview,
        PlatformOnboardingQueue $platformOnboardingQueue,
        PlatformPaymentHealth $platformPaymentHealth,
        PlatformRevenueTrend $platformRevenueTrend,
        PlatformTopBusinesses $platformTopBusinesses,
        BusinessRevenueSummary $businessRevenueSummary,
        BusinessRevenueTrend $businessRevenueTrend,
        BusinessOrderPipeline $businessOrderPipeline,
        BusinessActionQueue $businessActionQueue,
        BusinessRecentOrders $businessRecentOrders,
        BusinessTopProducts $businessTopProducts,
        BusinessLowStock $businessLowStock,
        BusinessCouponPerformance $businessCouponPerformance,
        BusinessCustomerMix $businessCustomerMix,
        BusinessTeamActivity $businessTeamActivity,
        BusinessPayoutSummary $businessPayoutSummary,
    ): Response {
        /** @var User $user */
        $user = $request->user();

        $range = DashboardRange::tryFrom((string) $request->query('range')) ?? DashboardRange::ThirtyDays;

        $businessId = getPermissionsTeamId();
        $isSuperAdmin = $user->isSuperAdmin();

        // Super-admin sees platform dashboard by default, unless explicitly requesting business view
        if ($isSuperAdmin && ($businessId === null || $request->query('view') !== 'business')) {
            return Inertia::render('dashboard', [
                'variant' => 'platform',
                'range' => $range->value,
                'rangeOptions' => DashboardRange::options(),
                'overview' => $platformOverview->handle($range),
                'onboardingQueue' => $platformOnboardingQueue->handle(),
                'paymentHealth' => $platformPaymentHealth->handle($range),
                'revenueTrend' => Inertia::defer(fn (): array => $platformRevenueTrend->handle($range)),
                'topBusinesses' => Inertia::defer(fn (): array => $platformTopBusinesses->handle($range)),
            ]);
        }

        if ($businessId === null) {
            return Inertia::render('dashboard', [
                'variant' => 'no_business',
                'range' => $range->value,
                'rangeOptions' => DashboardRange::options(),
            ]);
        }

        $business = Business::query()->findOrFail($businessId);

        $canViewPayments = $isSuperAdmin || $user->can('payments:view');
        $canViewOrders = $isSuperAdmin || $user->can('orders:view');
        $canViewProducts = $isSuperAdmin || $user->can('products:view');
        $canViewCoupons = $isSuperAdmin || $user->can('coupons:view');
        $canViewCustomers = $isSuperAdmin || $user->can('customers:view');
        $canViewMembers = $isSuperAdmin || $user->can('members:view');
        $canViewPayouts = $isSuperAdmin || $user->can('business:payouts');

        $includeAmounts = $canViewPayments;

        return Inertia::render('dashboard', [
            'variant' => 'business',
            'range' => $range->value,
            'rangeOptions' => DashboardRange::options(),
            'currency' => $business->currency ?? 'GHS',
            'storeUrl' => $business->status === BusinessStatus::Active ? route('storefront.show', $business) : null,
            'subscriptionNotice' => $this->subscriptionNotice($business),
            'canViewPayments' => $canViewPayments,
            'canViewPayouts' => $canViewPayouts,
            'pipeline' => $canViewOrders ? $businessOrderPipeline->handle($business) : null,
            'actionQueue' => $canViewOrders ? $businessActionQueue->handle($business, $includeAmounts) : null,
            'recentOrders' => $canViewOrders ? $businessRecentOrders->handle($business, $includeAmounts) : null,
            'lowStock' => $canViewProducts ? $businessLowStock->handle($business, $includeAmounts) : null,
            'revenueSummary' => $canViewPayments ? $businessRevenueSummary->handle($business, $range) : null,
            'revenueTrend' => $canViewPayments ? Inertia::defer(fn (): array => $businessRevenueTrend->handle($business, $range)) : null,
            'topProducts' => $canViewProducts ? Inertia::defer(fn (): array => $businessTopProducts->handle($business, $range, $includeAmounts)) : null,
            'couponPerformance' => $canViewCoupons ? Inertia::defer(fn (): array => $businessCouponPerformance->handle($business, $range)) : null,
            'customerMix' => $canViewCustomers ? Inertia::defer(fn (): array => $businessCustomerMix->handle($business, $range)) : null,
            'teamActivity' => $canViewMembers ? Inertia::defer(fn (): array => $businessTeamActivity->handle($business, $range, $includeAmounts)) : null,
            'payoutSummary' => $canViewPayouts ? Inertia::defer(fn (): array => $businessPayoutSummary->handle($business, $range)) : null,
        ]);
    }

    /**
     * Tells the business its fee is overdue before the store is paused, and that it is paused after.
     *
     * @return array{is_paused: bool, due_on: string, pauses_on: string|null}|null
     */
    private function subscriptionNotice(Business $business): ?array
    {
        $isPaused = $business->status === BusinessStatus::Paused;

        if (! $isPaused && ($business->subscription_paid_until === null || $business->subscription_paid_until->gte(today()))) {
            return null;
        }

        return [
            'is_paused' => $isPaused,
            'due_on' => $business->subscription_paid_until?->toDateString() ?? today()->toDateString(),
            'pauses_on' => $isPaused ? null : $business->subscriptionGraceEndsOn()?->addDay()->toDateString(),
        ];
    }
}
