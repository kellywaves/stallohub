import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { CouponAvailabilityBadge } from '@/components/coupons/coupon-availability-badge';
import CouponFormDialog from '@/components/coupons/coupon-form-dialog';
import DeleteCouponDialog from '@/components/coupons/delete-coupon-dialog';
import type { Coupon, Option } from '@/components/coupons/types';
import { validity } from '@/components/coupons/validity';
import Heading from '@/components/heading';
import { MobileActionBar } from '@/components/mobile/mobile-action-bar';
import {
    OrderStatusBadge,
    PaymentStatusBadge,
} from '@/components/orders/order-status-badges';
import PaginatedPagination from '@/components/paginated-pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useCan } from '@/lib/can';
import { useMoney } from '@/lib/money';
import { index as couponsIndex, show as couponsShow } from '@/routes/coupons';
import { show as ordersShow } from '@/routes/orders';

type Redemption = {
    id: string;
    amount: string;
    released_at: string | null;
    created_at: string;
    customer: { id: string; name: string; phone: string } | null;
    order: {
        id: string;
        order_number: number;
        status: string;
        payment_status: string;
    } | null;
};

interface Props {
    coupon: Coupon;
    stats: { active_uses: number; paid_uses: number; discount_given: string };
    redemptions: {
        data: Redemption[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    typeOptions: Option[];
}

export default function ShowCoupon({
    coupon,
    stats,
    redemptions,
    typeOptions,
}: Props) {
    const can = useCan();
    const money = useMoney();

    setLayoutProps({
        breadcrumbs: [
            { title: 'Coupons', href: couponsIndex() },
            { title: coupon.code, href: couponsShow(coupon.id) },
        ],
    });

    return (
        <>
            <Head title={`Coupon ${coupon.code}`} />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Heading
                            title={coupon.code}
                            description={coupon.summary}
                        />
                        <CouponAvailabilityBadge
                            availability={coupon.availability}
                        />
                    </div>

                    {/* On phones these live in the sticky action bar below. */}
                    <div className="hidden gap-2 md:flex">
                        {can('coupons:update') && (
                            <CouponFormDialog
                                coupon={coupon}
                                typeOptions={typeOptions}
                            >
                                <Button variant="outline">
                                    <Pencil className="mr-2 size-4" />
                                    Edit
                                </Button>
                            </CouponFormDialog>
                        )}
                        {can('coupons:delete') && (
                            <DeleteCouponDialog coupon={coupon}>
                                <Button variant="outline">
                                    <Trash2 className="mr-2 size-4" />
                                    Delete
                                </Button>
                            </DeleteCouponDialog>
                        )}
                    </div>
                </div>

                <div className="grid grid-cols-3 gap-2 sm:gap-4">
                    <Stat
                        label="Uses"
                        value={`${stats.active_uses}${coupon.usage_limit !== null ? ` / ${coupon.usage_limit}` : ''}`}
                        hint="On orders that were not cancelled or expired"
                    />
                    <Stat
                        label="Paid orders"
                        value={String(stats.paid_uses)}
                        hint="Uses on orders the customer has paid"
                    />
                    <Stat
                        label="Discount given"
                        value={money(stats.discount_given)}
                        hint="Taken off paid orders"
                    />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Rules</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-2 text-sm sm:grid-cols-2">
                            <Row label="Discount">{coupon.summary}</Row>
                            <Row label="Minimum order">
                                {coupon.minimum_order_amount
                                    ? money(coupon.minimum_order_amount)
                                    : 'None'}
                            </Row>
                            <Row label="Per customer">
                                {coupon.usage_limit_per_customer === null
                                    ? 'No limit'
                                    : `${coupon.usage_limit_per_customer}×`}
                            </Row>
                            <Row label="Valid">{validity(coupon)}</Row>
                        </dl>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Orders</CardTitle>
                        <CardDescription>
                            Every order this coupon was put on, newest first.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        {redemptions.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Not used yet.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {redemptions.data.map((redemption) => (
                                    <li
                                        key={redemption.id}
                                        className="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-2 py-3 sm:flex sm:flex-wrap sm:justify-between"
                                    >
                                        <div className="min-w-0">
                                            <p className="font-medium">
                                                {redemption.order &&
                                                can('orders:view') ? (
                                                    <Link
                                                        href={ordersShow(
                                                            redemption.order.id,
                                                        )}
                                                        className="underline underline-offset-4"
                                                    >
                                                        Order #
                                                        {
                                                            redemption.order
                                                                .order_number
                                                        }
                                                    </Link>
                                                ) : (
                                                    `Order #${redemption.order?.order_number ?? '—'}`
                                                )}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {redemption.customer?.name ??
                                                    'No customer'}{' '}
                                                ·{' '}
                                                {new Date(
                                                    redemption.created_at,
                                                ).toLocaleString()}
                                            </p>
                                        </div>
                                        {/* Phones: order and amount on one line, badges below. */}
                                        <div className="contents sm:flex sm:flex-wrap sm:items-center sm:gap-2">
                                            <span className="justify-self-end font-medium">
                                                −{money(redemption.amount)}
                                            </span>
                                            <span className="col-span-2 flex flex-wrap gap-1 sm:contents">
                                                {redemption.released_at ? (
                                                    <Badge variant="outline">
                                                        Released
                                                    </Badge>
                                                ) : (
                                                    redemption.order && (
                                                        <>
                                                            <OrderStatusBadge
                                                                status={
                                                                    redemption
                                                                        .order
                                                                        .status
                                                                }
                                                            />
                                                            <PaymentStatusBadge
                                                                status={
                                                                    redemption
                                                                        .order
                                                                        .payment_status
                                                                }
                                                            />
                                                        </>
                                                    )
                                                )}
                                            </span>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <PaginatedPagination
                            links={redemptions.links}
                            currentPage={redemptions.current_page}
                            lastPage={redemptions.last_page}
                        />
                    </CardContent>
                </Card>
            </div>

            {(can('coupons:update') || can('coupons:delete')) && (
                <MobileActionBar>
                    {can('coupons:delete') && (
                        <DeleteCouponDialog coupon={coupon}>
                            <Button
                                variant="outline"
                                size="icon-lg"
                                aria-label="Delete coupon"
                            >
                                <Trash2 className="size-5 text-destructive" />
                            </Button>
                        </DeleteCouponDialog>
                    )}
                    {can('coupons:update') && (
                        <CouponFormDialog
                            coupon={coupon}
                            typeOptions={typeOptions}
                        >
                            <Button size="lg" className="flex-1">
                                <Pencil className="size-4" />
                                Edit coupon
                            </Button>
                        </CouponFormDialog>
                    )}
                </MobileActionBar>
            )}
        </>
    );
}

function Stat({
    label,
    value,
    hint,
}: {
    label: string;
    value: string;
    hint: string;
}) {
    return (
        <Card className="max-sm:[--card-spacing:--spacing(3)]">
            <CardContent className="grid gap-1">
                <p className="text-xs text-muted-foreground sm:text-sm">
                    {label}
                </p>
                <p className="text-lg font-semibold tabular-nums sm:text-2xl">
                    {value}
                </p>
                {/* Too long for a third of a phone screen. */}
                <p className="hidden text-xs text-muted-foreground sm:block">
                    {hint}
                </p>
            </CardContent>
        </Card>
    );
}

function Row({ label, children }: { label: string; children: string }) {
    return (
        <div className="grid grid-cols-2 gap-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}
