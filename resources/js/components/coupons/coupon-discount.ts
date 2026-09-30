import { toMinor } from '@/components/orders/order-items-editor';

/**
 * A coupon's rules as returned by the coupon check, so the discount can follow the items live.
 */
export type CouponRules = {
    code: string;
    summary: string;
    type: 'percentage' | 'fixed';
    value: string;
    maximum_discount: string | null;
    minimum_order_amount: string | null;
};

/**
 * Mirrors Coupon::discountFor() and RepriceOrder on the server: the coupon comes off after the
 * manual discount and never takes the order below zero. The server works it out again on save.
 */
export function couponDiscountMinor(
    rules: CouponRules,
    subtotalMinor: number,
    manualDiscountMinor: number,
): number {
    let discount =
        rules.type === 'percentage'
            ? Math.floor((subtotalMinor * toMinor(rules.value)) / 10_000)
            : toMinor(rules.value);

    if (rules.type === 'percentage' && rules.maximum_discount !== null) {
        discount = Math.min(discount, toMinor(rules.maximum_discount));
    }

    return Math.max(
        0,
        Math.min(discount, subtotalMinor, subtotalMinor - manualDiscountMinor),
    );
}

export function meetsCouponMinimum(
    rules: CouponRules,
    subtotalMinor: number,
): boolean {
    return (
        rules.minimum_order_amount === null ||
        subtotalMinor >= toMinor(rules.minimum_order_amount)
    );
}
