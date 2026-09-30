import { Head, Link } from '@inertiajs/react';
import { Eye, Pencil, Plus, Trash2 } from 'lucide-react';
import { CouponAvailabilityBadge } from '@/components/coupons/coupon-availability-badge';
import CouponFormDialog from '@/components/coupons/coupon-form-dialog';
import CouponListCard from '@/components/coupons/coupon-list-card';
import DeleteCouponDialog from '@/components/coupons/delete-coupon-dialog';
import type { Coupon, Option } from '@/components/coupons/types';
import { validity } from '@/components/coupons/validity';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import { MobileFab } from '@/components/mobile/mobile-fab';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { useMoney } from '@/lib/money';
import { index as couponsIndex, show as couponsShow } from '@/routes/coupons';

interface Props {
    coupons: {
        data: Coupon[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: Record<string, string>;
    typeOptions: Option[];
}

export default function CouponsIndex({ coupons, typeOptions }: Props) {
    const can = useCan();
    const money = useMoney();

    const columns = [
        {
            header: 'Code',
            render: (coupon: Coupon) => (
                <div className="min-w-0">
                    <p className="font-mono font-medium">{coupon.code}</p>
                    <p className="truncate text-xs text-muted-foreground">
                        {coupon.summary}
                        {coupon.minimum_order_amount &&
                            ` · min ${money(coupon.minimum_order_amount)}`}
                    </p>
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Status',
            render: (coupon: Coupon) => (
                <CouponAvailabilityBadge availability={coupon.availability} />
            ),
            showOnMobile: true,
            className: 'w-32',
        },
        {
            header: 'Uses',
            render: (coupon: Coupon) => (
                <div className="text-sm">
                    <p>
                        {coupon.active_uses}
                        {coupon.usage_limit !== null &&
                            ` / ${coupon.usage_limit}`}
                    </p>
                    {coupon.usage_limit_per_customer === 1 && (
                        <p className="text-xs text-muted-foreground">
                            Once per customer
                        </p>
                    )}
                </div>
            ),
            className: 'w-36',
        },
        {
            header: 'Valid',
            render: (coupon: Coupon) => (
                <span className="text-sm text-muted-foreground">
                    {validity(coupon)}
                </span>
            ),
            className: 'w-56',
        },
    ];

    return (
        <>
            <Head title="Coupons" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4 md:gap-6">
                {/* On phones the top bar carries the title and the floating button the action. */}
                <div className="hidden flex-wrap items-start justify-between gap-4 md:flex">
                    <Heading
                        title="Coupons"
                        description="Codes that take money off an order. Staff apply them on orders; customers can enter them on their order link."
                    />

                    {can('coupons:create') && (
                        <CouponFormDialog typeOptions={typeOptions}>
                            <Button>
                                <Plus className="mr-2 size-4" />
                                New coupon
                            </Button>
                        </CouponFormDialog>
                    )}
                </div>

                <DataTableWithSearch
                    data={coupons}
                    columns={columns}
                    searchPlaceholder="Search codes..."
                    searchUrl={couponsIndex.url()}
                    itemLabel="coupons"
                    renderMobileItem={(coupon: Coupon) => (
                        <CouponListCard coupon={coupon} money={money} />
                    )}
                    renderActions={(coupon: Coupon) => (
                        <div className="flex gap-1">
                            <Button
                                variant="ghost"
                                size="icon-xs"
                                title="View"
                                asChild
                            >
                                <Link href={couponsShow(coupon.id)}>
                                    <Eye className="size-4" />
                                </Link>
                            </Button>
                            {can('coupons:update') && (
                                <CouponFormDialog
                                    coupon={coupon}
                                    typeOptions={typeOptions}
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon-xs"
                                        title="Edit"
                                    >
                                        <Pencil className="size-4" />
                                    </Button>
                                </CouponFormDialog>
                            )}
                            {can('coupons:delete') && (
                                <DeleteCouponDialog coupon={coupon}>
                                    <Button
                                        variant="ghost"
                                        size="icon-xs"
                                        title="Delete"
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                </DeleteCouponDialog>
                            )}
                        </div>
                    )}
                />

                {can('coupons:create') && (
                    <CouponFormDialog typeOptions={typeOptions}>
                        <MobileFab icon={Plus} label="New coupon" />
                    </CouponFormDialog>
                )}
            </div>
        </>
    );
}

CouponsIndex.layout = {
    breadcrumbs: [{ title: 'Coupons', href: couponsIndex() }],
};
