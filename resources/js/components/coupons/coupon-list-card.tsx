import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { CouponAvailabilityBadge } from '@/components/coupons/coupon-availability-badge';
import type { Coupon } from '@/components/coupons/types';
import { validity } from '@/components/coupons/validity';
import { show as couponsShow } from '@/routes/coupons';

/**
 * One coupon in the phone list: the whole card opens it, where it can be edited or deleted.
 */
export default function CouponListCard({
    coupon,
    money,
}: {
    coupon: Coupon;
    money: (amount: string) => string;
}) {
    return (
        <Link
            href={couponsShow(coupon.id)}
            prefetch
            className="flex items-center gap-3 rounded-xl border bg-card p-4 active:bg-muted"
        >
            <div className="grid min-w-0 flex-1 gap-1.5">
                <div className="flex items-center justify-between gap-3">
                    <p className="truncate font-mono font-semibold">
                        {coupon.code}
                    </p>
                    <CouponAvailabilityBadge
                        availability={coupon.availability}
                    />
                </div>
                <p className="truncate text-sm">
                    {coupon.summary}
                    {coupon.minimum_order_amount && (
                        <span className="text-muted-foreground">
                            {' '}
                            · min {money(coupon.minimum_order_amount)}
                        </span>
                    )}
                </p>
                <p className="flex flex-wrap gap-x-2 text-xs text-muted-foreground">
                    <span>
                        {coupon.active_uses}
                        {coupon.usage_limit !== null &&
                            ` / ${coupon.usage_limit}`}{' '}
                        used
                        {coupon.usage_limit_per_customer === 1 &&
                            ', once per customer'}
                    </span>
                    <span>· {validity(coupon)}</span>
                </p>
            </div>
            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
        </Link>
    );
}
