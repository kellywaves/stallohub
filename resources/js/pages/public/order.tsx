import { Form, Head } from '@inertiajs/react';
import { Check, CheckCircle2, Clock, MapPin, ShoppingBag } from 'lucide-react';
import { useState } from 'react';
import AddressPicker, { addressFromRecord } from '@/components/address-picker';
import CouponField from '@/components/coupons/coupon-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import {
    destroy as destroyCoupon,
    store as storeCoupon,
} from '@/routes/public-orders/coupon';
import { update as updateDelivery } from '@/routes/public-orders/delivery';
import { store as startPayment } from '@/routes/public-orders/payments';

type PublicOrder = {
    token: string;
    order_number: number;
    status: string;
    payment_status: string;
    fulfillment_status: string;
    subtotal: string;
    discount: string;
    coupon_discount: string;
    coupon_code: string | null;
    accepts_coupons: boolean;
    tax: string;
    total: string;
    currency: string;
    payment_method: string;
    expires_at: string | null;
    created_at: string | null;
    customer_name: string | null;
    delivery: {
        delivery_address: string | null;
        delivery_city: string | null;
        delivery_region: string | null;
        delivery_country: string | null;
        delivery_latitude: number | string | null;
        delivery_longitude: number | string | null;
        delivery_mapbox_id: string | null;
        delivery_landmark: string | null;
    };
    accepts_delivery_changes: boolean;
    can_pay_online: boolean;
    items: Array<{
        id: string;
        product_name: string;
        variation_name: string | null;
        quantity: number;
        unit_price: string;
        total: string;
    }>;
};

interface Props {
    order: PublicOrder;
    business: {
        name: string;
        logo_url: string | null;
        store_url: string | null;
    };
}

const progressLabels: Record<string, string> = {
    unfulfilled: 'Order received',
    preparing: 'Being prepared',
    ready: 'Ready',
    assigned: 'Rider assigned',
    picked_up: 'With the rider',
    out_for_delivery: 'On the way',
    delivered: 'Delivered',
};

/**
 * What the customer follows from order to doorstep. "Picked up" is shown as part of
 * "Rider assigned": to the customer both mean a rider has their order.
 */
const trackingSteps = [
    { label: 'Order placed', reached: () => true },
    {
        label: 'Confirmed',
        reached: (order: PublicOrder) =>
            order.status === 'confirmed' || order.status === 'completed',
    },
    { label: 'Preparing', fulfillment: 'preparing' },
    { label: 'Ready', fulfillment: 'ready' },
    { label: 'Rider assigned', fulfillment: 'assigned' },
    { label: 'Out for delivery', fulfillment: 'out_for_delivery' },
    { label: 'Delivered', fulfillment: 'delivered' },
    {
        label: 'Completed',
        reached: (order: PublicOrder) => order.status === 'completed',
    },
] as const;

const fulfillmentOrder = [
    'unfulfilled',
    'preparing',
    'ready',
    'assigned',
    'picked_up',
    'out_for_delivery',
    'delivered',
];

function hasReached(
    step: (typeof trackingSteps)[number],
    order: PublicOrder,
): boolean {
    if ('reached' in step) {
        return step.reached(order);
    }

    return (
        fulfillmentOrder.indexOf(order.fulfillment_status) >=
        fulfillmentOrder.indexOf(step.fulfillment)
    );
}

export default function PublicOrderPage({ order, business }: Props) {
    const money = (amount: string) => formatMoney(amount, order.currency);
    const [location, setLocation] = useState(() =>
        addressFromRecord(order.delivery, 'delivery_'),
    );
    const isPaid = order.payment_status === 'paid';
    const isClosed = ['cancelled', 'expired'].includes(order.status);
    const paysOnDelivery = order.payment_method === 'Cash';

    return (
        <>
            <Head title={`Order #${order.order_number} · ${business.name}`} />

            <div className="min-h-svh bg-muted/40">
                <div className="mx-auto flex max-w-lg flex-col gap-4 px-4 py-6">
                    <header className="flex items-center gap-3">
                        <div className="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border bg-background">
                            {business.logo_url ? (
                                <img
                                    src={business.logo_url}
                                    alt=""
                                    className="size-full object-cover"
                                />
                            ) : (
                                <ShoppingBag className="size-5 text-muted-foreground" />
                            )}
                        </div>
                        <div>
                            <h1 className="font-semibold">{business.name}</h1>
                            <p className="text-sm text-muted-foreground">
                                Order #{order.order_number}
                            </p>
                        </div>
                    </header>

                    <StatusPanel
                        order={order}
                        isPaid={isPaid}
                        isClosed={isClosed}
                        paysOnDelivery={paysOnDelivery}
                    />

                    {!isClosed && <OrderTimeline order={order} />}

                    <section className="rounded-xl border bg-background p-4">
                        <h2 className="mb-3 font-medium">Your order</h2>
                        <ul className="divide-y text-sm">
                            {order.items.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex justify-between gap-4 py-2"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {item.product_name}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {item.variation_name &&
                                                `${item.variation_name} · `}
                                            {item.quantity} ×{' '}
                                            {money(item.unit_price)}
                                        </p>
                                    </div>
                                    <span className="font-medium">
                                        {money(item.total)}
                                    </span>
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
                                Delivery is paid to the rider when your order
                                arrives.
                            </p>
                            {(order.coupon_code || order.accepts_coupons) && (
                                <div className="mt-2">
                                    <CouponField
                                        appliedCode={order.coupon_code}
                                        discount={money(order.coupon_discount)}
                                        applyAction={storeCoupon.form(
                                            order.token,
                                        )}
                                        removeAction={destroyCoupon.form(
                                            order.token,
                                        )}
                                        canChange={order.accepts_coupons}
                                    />
                                </div>
                            )}
                        </div>
                    </section>

                    <section className="rounded-xl border bg-background p-4">
                        <h2 className="mb-1 flex items-center gap-2 font-medium">
                            <MapPin className="size-4" />
                            Delivery details
                        </h2>
                        {order.accepts_delivery_changes ? (
                            <Form
                                {...updateDelivery.form(order.token)}
                                options={{ preserveScroll: true }}
                                disableWhileProcessing
                                className="mt-3 grid gap-3"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <p className="text-sm text-muted-foreground">
                                            Check where the rider should bring
                                            your order.
                                        </p>
                                        <AddressPicker
                                            value={location}
                                            onChange={setLocation}
                                            errors={errors}
                                            prefix="delivery_"
                                            withHiddenInputs
                                        />
                                        <DeliveryField
                                            name="delivery_landmark"
                                            label="Landmark"
                                            placeholder="Near the Shell station"
                                            defaultValue={
                                                order.delivery.delivery_landmark
                                            }
                                            error={errors.delivery_landmark}
                                        />
                                        <Button
                                            type="submit"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            Save delivery details
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ) : (
                            <div className="mt-2 grid gap-0.5 text-sm">
                                <p>{order.delivery.delivery_address || '—'}</p>
                                <p className="text-muted-foreground">
                                    {[
                                        order.delivery.delivery_city,
                                        order.delivery.delivery_region,
                                    ]
                                        .filter(Boolean)
                                        .join(', ')}
                                </p>
                                {order.delivery.delivery_landmark && (
                                    <p className="text-muted-foreground">
                                        Near {order.delivery.delivery_landmark}
                                    </p>
                                )}
                            </div>
                        )}
                    </section>

                    {!isPaid && !isClosed && (
                        <section className="rounded-xl border bg-background p-4">
                            {order.can_pay_online ? (
                                <Form {...startPayment.form(order.token)}>
                                    {({ processing }) => (
                                        <>
                                            <Button
                                                type="submit"
                                                className="w-full"
                                                size="lg"
                                                disabled={processing}
                                            >
                                                {processing && <Spinner />}
                                                Pay {money(order.total)} with
                                                MoMo or card
                                            </Button>
                                            <p className="mt-2 text-center text-xs text-muted-foreground">
                                                Secure payment by Paystack.
                                                Approve the prompt on your phone
                                                to finish.
                                            </p>
                                        </>
                                    )}
                                </Form>
                            ) : (
                                <p className="text-center text-sm text-muted-foreground">
                                    {paysOnDelivery
                                        ? `Pay ${money(order.total)} when the rider brings your order.`
                                        : `Pay ${business.name} as agreed in your chat. This page updates once they confirm your payment.`}
                                </p>
                            )}
                        </section>
                    )}

                    {business.store_url && (
                        <a
                            href={business.store_url}
                            className="text-center text-sm font-medium text-primary underline-offset-4 hover:underline"
                        >
                            Continue shopping at {business.name}
                        </a>
                    )}
                </div>
            </div>
        </>
    );
}

function StatusPanel({
    order,
    isPaid,
    isClosed,
    paysOnDelivery,
}: {
    order: PublicOrder;
    isPaid: boolean;
    isClosed: boolean;
    paysOnDelivery: boolean;
}) {
    if (isClosed) {
        return (
            <div className="rounded-xl border border-destructive/30 bg-destructive/5 p-4 text-sm">
                This order was{' '}
                {order.status === 'expired'
                    ? 'not paid in time and has expired'
                    : 'cancelled'}
                . Message the shop if you still want these items.
            </div>
        );
    }

    if (!isPaid && paysOnDelivery) {
        const isConfirmed = order.status === 'confirmed';

        return (
            <div className="flex gap-3 rounded-xl border bg-background p-4 text-sm">
                {isConfirmed ? (
                    <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                ) : (
                    <Clock className="mt-0.5 size-4 shrink-0 text-amber-600" />
                )}
                <div>
                    <p className="font-medium">
                        {isConfirmed
                            ? 'Order confirmed — pay on delivery'
                            : 'Waiting for the shop to confirm'}
                    </p>
                    <p className="text-muted-foreground">
                        {isConfirmed
                            ? progressLabels[order.fulfillment_status]
                            : 'You will pay when your order arrives.'}
                    </p>
                </div>
            </div>
        );
    }

    if (!isPaid) {
        return (
            <div className="flex gap-3 rounded-xl border bg-background p-4 text-sm">
                <Clock className="mt-0.5 size-4 shrink-0 text-amber-600" />
                <div>
                    <p className="font-medium">Waiting for payment</p>
                    {order.expires_at && (
                        <p className="text-muted-foreground">
                            Your items are held until{' '}
                            {new Date(order.expires_at).toLocaleString()}.
                        </p>
                    )}
                </div>
            </div>
        );
    }

    return (
        <div className="flex gap-3 rounded-xl border bg-background p-4 text-sm">
            <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
            <div>
                <p className="font-medium">
                    {order.status === 'completed'
                        ? 'Delivered — thank you!'
                        : 'Payment received'}
                </p>
                <p className="text-muted-foreground">
                    {progressLabels[order.fulfillment_status] ??
                        order.fulfillment_status}
                </p>
            </div>
        </div>
    );
}

function OrderTimeline({ order }: { order: PublicOrder }) {
    const currentIndex = trackingSteps.reduce(
        (last, step, index) => (hasReached(step, order) ? index : last),
        0,
    );

    return (
        <section className="rounded-xl border bg-background p-4">
            <h2 className="mb-3 font-medium">Order progress</h2>
            <ol className="grid gap-3">
                {trackingSteps.map((step, index) => {
                    const isDone = index < currentIndex;
                    const isCurrent = index === currentIndex;

                    return (
                        <li
                            key={step.label}
                            className="flex items-center gap-3 text-sm"
                            aria-current={isCurrent ? 'step' : undefined}
                        >
                            <span
                                className={cn(
                                    'flex size-6 shrink-0 items-center justify-center rounded-full border',
                                    isDone &&
                                        'border-emerald-600 bg-emerald-600 text-white',
                                    isCurrent &&
                                        'border-primary bg-primary text-primary-foreground',
                                )}
                            >
                                {isDone ? (
                                    <Check className="size-3.5" />
                                ) : (
                                    <span className="text-xs">{index + 1}</span>
                                )}
                            </span>
                            <span
                                className={cn(
                                    !isDone &&
                                        !isCurrent &&
                                        'text-muted-foreground',
                                    isCurrent && 'font-medium',
                                )}
                            >
                                {step.label}
                            </span>
                        </li>
                    );
                })}
            </ol>
        </section>
    );
}

function DeliveryField({
    name,
    label,
    defaultValue,
    error,
    placeholder,
    required = false,
}: {
    name: string;
    label: string;
    defaultValue: string | null;
    error?: string;
    placeholder?: string;
    required?: boolean;
}) {
    return (
        <div className="grid gap-1.5">
            <Label htmlFor={name}>{label}</Label>
            <Input
                id={name}
                name={name}
                defaultValue={defaultValue ?? ''}
                placeholder={placeholder}
                required={required}
            />
            <InputError message={error} />
        </div>
    );
}
