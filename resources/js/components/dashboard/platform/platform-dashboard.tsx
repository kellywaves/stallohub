import { Deferred, Link } from '@inertiajs/react';
import {
    Activity,
    AlertCircle,
    ArrowUpRight,
    Building,
    CheckCircle2,
    Clock,
    DollarSign,
    Shield,
    ShoppingBag,
    Users,
} from 'lucide-react';
import { RangeSwitcher } from '@/components/dashboard/range-switcher';
import { RevenueChart } from '@/components/dashboard/revenue-chart';
import { StatCard } from '@/components/dashboard/stat-card';
import { WidgetSkeleton } from '@/components/dashboard/widget-skeleton';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatMoney } from '@/lib/money';
import {
    index as adminBusinessesIndex,
    show as adminBusinessesShow,
} from '@/routes/admin/businesses';
import { index as adminEventsIndex } from '@/routes/admin/payment-events';
import { index as adminPaymentsIndex } from '@/routes/admin/payments';
import type { DashboardPageProps } from '@/types/dashboard';

export function PlatformDashboard({
    overview,
    range,
    rangeOptions,
    onboardingQueue,
    paymentHealth,
    revenueTrend,
    topBusinesses,
}: DashboardPageProps) {
    return (
        <div className="flex flex-col gap-6 p-4 md:p-6">
            {/* Header */}
            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div className="flex items-center gap-2">
                        <Shield className="size-5 text-primary" />
                        <h1 className="text-xl font-bold tracking-tight text-foreground md:text-2xl">
                            Platform Administration
                        </h1>
                        <Badge
                            variant="secondary"
                            className="font-mono text-xs"
                        >
                            Super-Admin
                        </Badge>
                    </div>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        Network-wide multi-tenant metrics, onboarding pipeline,
                        and payment telemetry
                    </p>
                </div>

                <RangeSwitcher
                    current={range}
                    options={rangeOptions}
                    view="platform"
                />
            </div>

            {/* Overview KPI Cards */}
            {overview && (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        title="Platform GMV"
                        value={formatMoney(overview.revenue.total, 'GHS')}
                        delta={overview.revenue.delta}
                        icon={<DollarSign className="size-4" />}
                        trendLabel="vs previous period"
                    />

                    <StatCard
                        title="Paid Orders"
                        value={overview.orders.total}
                        delta={overview.orders.delta}
                        icon={<ShoppingBag className="size-4" />}
                        trendLabel="vs previous period"
                    />

                    <StatCard
                        title="Active Businesses"
                        value={overview.businesses.active}
                        subtitle={`${overview.businesses.total} total businesses onboarded`}
                        icon={<Building className="size-4" />}
                    />

                    <StatCard
                        title="Platform Users"
                        value={overview.users.total}
                        delta={overview.users.new_delta}
                        subtitle={`+${overview.users.new} registered in range`}
                        icon={<Users className="size-4" />}
                        trendLabel="new user growth"
                    />
                </div>
            )}

            {/* Charts & Top Businesses */}
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div className="lg:col-span-2">
                    <Deferred
                        data="revenueTrend"
                        fallback={
                            <WidgetSkeleton
                                title="Platform GMV Trend"
                                description="Loading network sales timeseries..."
                                height="h-64"
                            />
                        }
                    >
                        {revenueTrend && (
                            <RevenueChart
                                data={revenueTrend}
                                currency="GHS"
                                title="Platform Revenue Trend"
                                description="Platform-wide paid orders across all merchant storefronts"
                            />
                        )}
                    </Deferred>
                </div>

                <div>
                    <Deferred
                        data="topBusinesses"
                        fallback={
                            <WidgetSkeleton
                                title="Top Performing Businesses"
                                description="Loading shop rankings..."
                                height="h-64"
                            />
                        }
                    >
                        <Card className="h-full border-sidebar-border/70 dark:border-sidebar-border">
                            <CardHeader className="flex flex-row items-center justify-between pb-3">
                                <div>
                                    <CardTitle className="text-base font-semibold">
                                        Top Shops by GMV
                                    </CardTitle>
                                    <CardDescription className="text-xs">
                                        Highest sales in this window
                                    </CardDescription>
                                </div>
                                <Link
                                    href={adminBusinessesIndex.url()}
                                    className="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                                >
                                    <span>All</span>
                                    <ArrowUpRight className="size-3.5" />
                                </Link>
                            </CardHeader>
                            <CardContent className="pt-0">
                                {!topBusinesses ||
                                topBusinesses.length === 0 ? (
                                    <div className="flex h-48 items-center justify-center text-xs text-muted-foreground">
                                        No business sales recorded in this
                                        window.
                                    </div>
                                ) : (
                                    <div className="space-y-3">
                                        {topBusinesses.map((shop, idx) => (
                                            <div
                                                key={shop.id}
                                                className="flex items-center justify-between gap-3 border-b border-sidebar-border/40 pb-2.5 last:border-none last:pb-0"
                                            >
                                                <div className="flex items-center gap-2.5">
                                                    <div className="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[11px] font-bold text-primary">
                                                        {idx + 1}
                                                    </div>
                                                    <div>
                                                        <Link
                                                            href={adminBusinessesShow.url(
                                                                {
                                                                    business:
                                                                        shop.id,
                                                                },
                                                            )}
                                                            className="text-xs font-medium text-foreground hover:text-primary hover:underline"
                                                        >
                                                            {shop.name}
                                                        </Link>
                                                        <div className="text-[11px] text-muted-foreground">
                                                            {shop.orders_count}{' '}
                                                            orders
                                                        </div>
                                                    </div>
                                                </div>

                                                <div className="text-right text-xs font-semibold text-foreground">
                                                    {formatMoney(
                                                        shop.revenue,
                                                        'GHS',
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </Deferred>
                </div>
            </div>

            {/* Bottom Row: Onboarding Queue & Payment Health */}
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                {/* Onboarding Applications Queue */}
                <Card className="border-sidebar-border/70 dark:border-sidebar-border">
                    <CardHeader className="flex flex-row items-center justify-between pb-3">
                        <div>
                            <div className="flex items-center gap-2">
                                <Clock className="size-4 text-amber-500" />
                                <CardTitle className="text-base font-semibold">
                                    Merchant Review Queue
                                </CardTitle>
                                {overview &&
                                    overview.businesses.under_review > 0 && (
                                        <Badge
                                            variant="destructive"
                                            className="text-[10px]"
                                        >
                                            {overview.businesses.under_review}{' '}
                                            pending
                                        </Badge>
                                    )}
                            </div>
                            <CardDescription className="text-xs">
                                Self-onboarded shops awaiting verification &
                                activation
                            </CardDescription>
                        </div>
                        <Link
                            href={adminBusinessesIndex.url()}
                            className="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                        >
                            <span>Directory</span>
                            <ArrowUpRight className="size-3.5" />
                        </Link>
                    </CardHeader>
                    <CardContent className="pt-0">
                        {!onboardingQueue || onboardingQueue.length === 0 ? (
                            <div className="flex h-36 flex-col items-center justify-center gap-1 text-xs text-muted-foreground">
                                <CheckCircle2 className="size-5 text-emerald-500" />
                                <span className="font-medium text-foreground">
                                    Review queue is clear
                                </span>
                                <span>
                                    No merchant applications waiting for review.
                                </span>
                            </div>
                        ) : (
                            <div className="divide-y divide-sidebar-border/40">
                                {onboardingQueue.map((biz) => (
                                    <div
                                        key={biz.id}
                                        className="flex items-center justify-between gap-3 py-3"
                                    >
                                        <div className="space-y-0.5">
                                            <div className="flex items-center gap-2">
                                                <Link
                                                    href={adminBusinessesShow.url(
                                                        { business: biz.id },
                                                    )}
                                                    className="text-xs font-medium text-foreground hover:text-primary hover:underline"
                                                >
                                                    {biz.name}
                                                </Link>
                                                <Badge
                                                    variant={
                                                        biz.status ===
                                                        'under_review'
                                                            ? 'outline'
                                                            : 'secondary'
                                                    }
                                                    className="text-[10px]"
                                                >
                                                    {biz.status_label}
                                                </Badge>
                                            </div>
                                            <div className="text-[11px] text-muted-foreground">
                                                Applicant:{' '}
                                                {biz.creator?.name ?? '—'} (
                                                {biz.creator?.email ??
                                                    biz.creator?.phone ??
                                                    '—'}
                                                )
                                            </div>
                                        </div>

                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                            className="h-7 text-xs"
                                        >
                                            <Link
                                                href={adminBusinessesShow.url({
                                                    business: biz.id,
                                                })}
                                            >
                                                Review
                                            </Link>
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Gateway & Payment Telemetry */}
                {paymentHealth && (
                    <Card className="border-sidebar-border/70 dark:border-sidebar-border">
                        <CardHeader className="flex flex-row items-center justify-between pb-3">
                            <div>
                                <div className="flex items-center gap-2">
                                    <Activity className="size-4 text-emerald-500" />
                                    <CardTitle className="text-base font-semibold">
                                        Payment Gateway Health
                                    </CardTitle>
                                </div>
                                <CardDescription className="text-xs">
                                    Online payment success rates & refund ledger
                                </CardDescription>
                            </div>
                            <div className="flex items-center gap-3">
                                <Link
                                    href={adminPaymentsIndex.url()}
                                    className="text-xs font-medium text-primary hover:underline"
                                >
                                    Payments
                                </Link>
                                <Link
                                    href={adminEventsIndex.url()}
                                    className="text-xs font-medium text-primary hover:underline"
                                >
                                    Events
                                </Link>
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-4 pt-0">
                            <div className="grid grid-cols-3 gap-2 border border-sidebar-border/60 bg-muted/20 p-3">
                                <div>
                                    <span className="text-[11px] text-muted-foreground">
                                        Total Attempts
                                    </span>
                                    <div className="text-base font-bold text-foreground">
                                        {paymentHealth.total_attempts}
                                    </div>
                                </div>
                                <div>
                                    <span className="text-[11px] text-muted-foreground">
                                        Success Rate
                                    </span>
                                    <div className="text-base font-bold text-emerald-600 dark:text-emerald-400">
                                        {paymentHealth.success_rate}%
                                    </div>
                                </div>
                                <div>
                                    <span className="text-[11px] text-muted-foreground">
                                        Failed / Dropped
                                    </span>
                                    <div className="text-base font-bold text-rose-500">
                                        {paymentHealth.failed_attempts +
                                            paymentHealth.abandoned_attempts}
                                    </div>
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-3 text-xs">
                                <div className="border border-sidebar-border/40 p-2.5">
                                    <span className="text-muted-foreground">
                                        Failed Webhook Events
                                    </span>
                                    <div className="mt-1 flex items-center justify-between">
                                        <span className="font-semibold text-foreground">
                                            {
                                                paymentHealth.failed_transactions_count
                                            }
                                        </span>
                                        <Link
                                            href={adminEventsIndex.url()}
                                            className="text-[11px] text-primary hover:underline"
                                        >
                                            View logs &rarr;
                                        </Link>
                                    </div>
                                </div>

                                <div className="border border-sidebar-border/40 p-2.5">
                                    <span className="text-muted-foreground">
                                        Outstanding Refunds
                                    </span>
                                    <div className="mt-1 flex items-center justify-between">
                                        <span className="font-semibold text-foreground">
                                            {
                                                paymentHealth.outstanding_refunds_count
                                            }{' '}
                                            (
                                            {formatMoney(
                                                paymentHealth.outstanding_refunds_amount,
                                                'GHS',
                                            )}
                                            )
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                )}
            </div>
        </div>
    );
}
