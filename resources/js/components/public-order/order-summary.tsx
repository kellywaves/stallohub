import CouponField from '@/components/coupons/coupon-field';
import type { FormatMoney, PublicOrder } from '@/components/public-order/types';
import {
    destroy as destroyCoupon,
    store as storeCoupon,
} from '@/routes/public-orders/coupon';

export default function OrderSummary({
    order,
    money,
}: {
    order: PublicOrder;
    money: FormatMoney;
}) {
    return (
        <section className="rounded-xl border bg-background p-4">
            <h2 className="mb-3 font-medium">Your order</h2>
            <ul className="divide-y text-sm">
                {order.items.map((item) => (
                    <li
                        key={item.id}
                        className="flex justify-between gap-4 py-2"
                    >
                        <div>
                            <p className="font-medium">{item.product_name}</p>
                            <p className="text-muted-foreground">
                                {item.variation_name &&
                                    `${item.variation_name} · `}
                                {item.quantity} × {money(item.unit_price)}
                            </p>
                        </div>
                        <span className="font-medium">{money(item.total)}</span>
                    </li>
                ))}
            </ul>
            <div className="mt-2 grid gap-1 border-t pt-3 text-sm">
                {Number(order.discount) > 0 && (
                    <div className="flex justify-between text-muted-foreground">
                        <span>Discount</span>
                        <span>−{money(order.discount)}</span>
                    </div>
                )}
                {order.coupon_code && (
                    <div className="flex justify-between text-muted-foreground">
                        <span>Coupon {order.coupon_code}</span>
                        <span>−{money(order.coupon_discount)}</span>
                    </div>
                )}
                {Number(order.tax) > 0 && (
                    <div className="flex justify-between text-muted-foreground">
                        <span>Tax</span>
                        <span>{money(order.tax)}</span>
                    </div>
                )}
                <div className="flex justify-between text-base font-semibold">
                    <span>Total</span>
                    <span>{money(order.total)}</span>
                </div>
                <p className="text-xs text-muted-foreground">
                    Delivery is paid to the rider when your order arrives.
                </p>
                {(order.coupon_code || order.accepts_coupons) && (
                    <div className="mt-2">
                        <CouponField
                            appliedCode={order.coupon_code}
                            discount={money(order.coupon_discount)}
                            applyAction={storeCoupon.form(order.token)}
                            removeAction={destroyCoupon.form(order.token)}
                            canChange={order.accepts_coupons}
                        />
                    </div>
                )}
            </div>
        </section>
    );
}
