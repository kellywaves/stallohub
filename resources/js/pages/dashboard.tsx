import { Deferred, Head } from '@inertiajs/react';
import { DollarSign, ShoppingBag, TrendingUp } from 'lucide-react';
import { ActionQueue } from '@/components/dashboard/action-queue';
import { CouponPerformance } from '@/components/dashboard/coupon-performance';
import { CustomerMix } from '@/components/dashboard/customer-mix';
import { LowStock } from '@/components/dashboard/low-stock';
import { OrderPipeline } from '@/components/dashboard/order-pipeline';
import { PayoutSummary } from '@/components/dashboard/payout-summary';
import { PlatformDashboard } from '@/components/dashboard/platform/platform-dashboard';
import { RangeSwitcher } from '@/components/dashboard/range-switcher';
import { RecentOrders } from '@/components/dashboard/recent-orders';
import { RevenueChart } from '@/components/dashboard/revenue-chart';
import { StatCard } from '@/components/dashboard/stat-card';
import { TeamActivity } from '@/components/dashboard/team-activity';
import { TopProducts } from '@/components/dashboard/top-products';
import StoreLinkCard from '@/components/businesses/store-link-card';
import SubscriptionNoticeBanner from '@/components/businesses/subscription-notice-banner';
import { WidgetSkeleton } from '@/components/dashboard/widget-skeleton';
import PendingInvitationsBanner from '@/components/pending-invitations-banner';
import { Badge } from '@/components/ui/badge';
import { useCan, useCurrentBusiness } from '@/lib/can';
import { formatMoney } from '@/lib/money';
import { dashboard } from '@/routes';
import type { DashboardPageProps } from '@/types/dashboard';

export default function Dashboard(props: DashboardPageProps) {
    const {
        variant,
        range,
        rangeOptions,
        currency = 'GHS',
        revenueSummary,
        pipeline,
        actionQueue,
        recentOrders,
        lowStock,
        revenueTrend,
        topProducts,
        couponPerformance,
        customerMix,
        teamActivity,
        payoutSummary,
        storeUrl,
        subscriptionNotice,
    } = props;

    const can = useCan();
    const currentBusiness = useCurrentBusiness();

    // 1. Super-admin platform dashboard view
    if (variant === 'platform') {
        return (
            <>
                <Head title="Platform Dashboard" />
                <PlatformDashboard {...props} />
            </>
        );
    }

    // 2. User has no business attached
    if (variant === 'no_business') {
        return (
            <>
                <Head title="Dashboard" />
                <div className="flex flex-col gap-4 p-6">
                    <PendingInvitationsBanner />
                    <div className="rounded-xl border border-dashed border-sidebar-border p-8 text-center text-sm text-muted-foreground">
                        <p className="font-semibold text-foreground">
                            No Active Business Found
                        </p>
                        <p className="mt-1">
                            You are not currently linked to any active business.
                            Please accept an invitation above or complete
                            onboarding.
                        </p>
                    </div>
                </div>
            </>
        );
    }

    // 3. Business dashboard view (Owner, Admin, Staff)
    const canCreateOrders = can('orders:create');
    const canViewPayments = props.canViewPayments ?? false;
    const canViewPayouts = props.canViewPayouts ?? false;

    return (
        <>
            <Head
                title={
                    currentBusiness
                        ? `${currentBusiness.name} Dashboard`
                        : 'Dashboard'
                }
            />

            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PendingInvitationsBanner />

                {/* Dashboard Header */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div className="flex items-center gap-2">
                            <h1 className="text-xl font-bold tracking-tight text-foreground md:text-2xl">
                                {currentBusiness?.name ?? 'Business'} Dashboard
                            </h1>
                            {currentBusiness?.status_label && (
                                <Badge variant="outline" className="text-xs">
                                    {currentBusiness.status_label}
                                </Badge>
                            )}
                        </div>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            Real-time order fulfillment, catalogue alerts, and
                            sales performance
                        </p>
                    </div>

                    <RangeSwitcher current={range} options={rangeOptions} />
                </div>

                {subscriptionNotice && (
                    <SubscriptionNoticeBanner notice={subscriptionNotice} />
                )}

                {/* Store link: kept near the top so merchants can grab it and share it quickly */}
                {storeUrl && (
                    <StoreLinkCard
                        url={storeUrl}
                        businessName={currentBusiness?.name ?? 'our store'}
                    />
                )}

                {/* Revenue KPI Summary (Hidden for Staff) */}
                {canViewPayments && revenueSummary && (
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <StatCard
                            title="Total Revenue"
                            value={formatMoney(
                                revenueSummary.revenue.total,
                                currency,
                            )}
                            delta={revenueSummary.revenue.delta}
                            icon={<DollarSign className="size-4" />}
                            trendLabel="vs previous period"
                        />
                        <StatCard
                            title="Paid Orders"
                            value={revenueSummary.paid_orders.total}
                            delta={revenueSummary.paid_orders.delta}
                            icon={<ShoppingBag className="size-4" />}
                            trendLabel="vs previous period"
                        />
                        <StatCard
                            title="Average Order Value"
                            value={formatMoney(
                                revenueSummary.average_order_value.total,
                                currency,
                            )}
                            delta={revenueSummary.average_order_value.delta}
                            icon={<TrendingUp className="size-4" />}
                            trendLabel="vs previous period"
                        />
                    </div>
                )}

                {/* Operations Section (Visible for all roles) */}
                {pipeline && <OrderPipeline data={pipeline} />}

                {actionQueue && (
                    <ActionQueue
                        data={actionQueue}
                        currency={currency}
                        canCreateOrder={canCreateOrders}
                    />
                )}

                {/* Revenue Trend Chart (Deferred - Gated by payments:view) */}
                {canViewPayments && (
                    <Deferred
                        data="revenueTrend"
                        fallback={
                            <WidgetSkeleton
                                title="Revenue Trend"
                                description="Loading performance timeseries..."
                                height="h-64"
                            />
                        }
                    >
                        {revenueTrend && (
                            <RevenueChart
                                data={revenueTrend}
                                currency={currency}
                                title="Sales & Order Trend"
                                description="Historical paid order performance across this period"
                            />
                        )}
                    </Deferred>
                )}

                {/* Operations Grid: Recent Orders & Low Stock */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <div
                        className={lowStock ? 'lg:col-span-2' : 'lg:col-span-3'}
                    >
                        {recentOrders && (
                            <RecentOrders
                                orders={recentOrders}
                                currency={currency}
                            />
                        )}
                    </div>

                    {lowStock && (
                        <div>
                            <LowStock items={lowStock} />
                        </div>
                    )}
                </div>

                {/* Detailed Analytics & Management (Deferred Widgets) */}
                <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    {/* Top Products */}
                    <Deferred
                        data="topProducts"
                        fallback={
                            <WidgetSkeleton
                                title="Top Products"
                                description="Loading best selling items..."
                            />
                        }
                    >
                        {topProducts && (
                            <TopProducts
                                products={topProducts}
                                currency={currency}
                            />
                        )}
                    </Deferred>

                    {/* Customer Mix */}
                    {customerMix !== undefined && (
                        <Deferred
                            data="customerMix"
                            fallback={
                                <WidgetSkeleton
                                    title="Customer Retention"
                                    description="Loading customer distribution..."
                                />
                            }
                        >
                            {customerMix && <CustomerMix data={customerMix} />}
                        </Deferred>
                    )}

                    {/* Coupons & Promotions */}
                    {couponPerformance !== undefined && (
                        <Deferred
                            data="couponPerformance"
                            fallback={
                                <WidgetSkeleton
                                    title="Coupons & Discounts"
                                    description="Loading coupon usage..."
                                />
                            }
                        >
                            {couponPerformance && (
                                <CouponPerformance
                                    data={couponPerformance}
                                    currency={currency}
                                />
                            )}
                        </Deferred>
                    )}

                    {/* Team Productivity */}
                    {teamActivity !== undefined && (
                        <Deferred
                            data="teamActivity"
                            fallback={
                                <WidgetSkeleton
                                    title="Team Productivity"
                                    description="Loading member activity..."
                                />
                            }
                        >
                            {teamActivity && (
                                <TeamActivity
                                    items={teamActivity}
                                    currency={currency}
                                />
                            )}
                        </Deferred>
                    )}

                    {/* Payouts & Settlements (Owner Only) */}
                    {canViewPayouts && payoutSummary !== undefined && (
                        <Deferred
                            data="payoutSummary"
                            fallback={
                                <WidgetSkeleton
                                    title="Payouts & Settlements"
                                    description="Loading settlement telemetry..."
                                />
                            }
                        >
                            {payoutSummary && (
                                <PayoutSummary
                                    data={payoutSummary}
                                    currency={currency}
                                />
                            )}
                        </Deferred>
                    )}
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
