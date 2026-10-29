import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { Ban, CircleCheck, CircleX, Pencil, ThumbsUp } from 'lucide-react';
import CouponField from '@/components/coupons/coupon-field';
import Heading from '@/components/heading';
import EditDeliveryDialog from '@/components/orders/edit-delivery-dialog';
import FulfillmentProgress from '@/components/orders/fulfillment-progress';
import OrderMobileActions from '@/components/orders/order-mobile-actions';
import OrderPayments from '@/components/orders/order-payments';
import PaymentRequestPanel from '@/components/orders/payment-request-panel';
import type { PaymentRequestProps } from '@/components/orders/payment-request-panel';
import type { OrderPayment } from '@/components/orders/order-payments';
import { OrderBadges } from '@/components/orders/order-status-badges';
import ShareOrderButtons from '@/components/orders/share-order-buttons';
import type { Option } from '@/components/orders/types';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import { show as customersShow } from '@/routes/customers';
import { index as ordersIndex, show as ordersShow } from '@/routes/orders';
import { store as cancelOrder } from '@/routes/orders/cancellation';
import { store as confirmOrder } from '@/routes/orders/confirmation';
import {
    destroy as destroyOrderCoupon,
    store as storeOrderCoupon,
} from '@/routes/orders/coupon';
import { edit as editOrderItems } from '@/routes/orders/items';
import { update as updateFulfillment } from '@/routes/orders/fulfillment';
import { update as updatePayment } from '@/routes/orders/payment';

type OrderDetails = {
    id: string;
    order_number: number;
    tracking_code: string | null;
    subtotal: string;
    discount: string;
    coupon_discount: string;
    coupon: { code: string; summary: string } | null;
    tax: string;
    total: string;
    delivery_address: string | null;
    delivery_city: string | null;
    delivery_region: string | null;
    delivery_country: string | null;
    delivery_latitude: number | string | null;
    delivery_longitude: number | string | null;
    delivery_mapbox_id: string | null;
    delivery_landmark: string | null;
    notes: string | null;
    expires_at: string | null;
    paid_at: string | null;
    completed_at: string | null;
    created_at: string;
    status: string;
    payment_status: string;
    fulfillment_status: string;
    payment_method: string;
    created_by: string | null;
    source: string;
    customer: {
        id: string;
        name: string;
        phone: string;
        email: string | null;
    } | null;
    items: Array<{
        id: string;
        product_name: string;
        variation_name: string | null;
        quantity: number;
        unit_price: string;
        total: string;
    }>;
};

type StockMovement = {
    id: string;
    type: string;
    quantity: number;
    product: string;
    created_at: string;
};

interface Props {
    order: OrderDetails;
    stockMovements: StockMovement[];
    payments: OrderPayment[];
    share: { url: string; whatsapp_url: string | null };
    paymentRequest: PaymentRequestProps;
    actions: {
        can_update: boolean;
        can_confirm: boolean;
        can_mark_paid: boolean;
        can_request_payment: boolean;
        can_mark_failed: boolean;
        can_cancel: boolean;
        can_edit_items: boolean;
        can_change_coupon: boolean;
        next_fulfillment_step: Option | null;
    };
}

export default function ShowOrder({
    order,
    stockMovements,
    payments,
    share,
    paymentRequest,
    actions,
}: Props) {
    const money = useMoney();

    setLayoutProps({
        breadcrumbs: [
            { title: 'Orders', href: ordersIndex() },
            { title: `#${order.order_number}`, href: ordersShow(order.id) },
        ],
    });

    const awaitingPayment =
        order.payment_status !== 'paid' &&
        !['completed', 'cancelled', 'expired'].includes(order.status);

    const recordPayment = (outcome: 'paid' | 'failed') =>
        router.put(
            updatePayment.url(order.id),
            { payment_status: outcome },
            { preserveScroll: true },
        );

    const advance = (step: string) =>
        router.put(
            updateFulfillment.url(order.id),
            { fulfillment_status: step },
            { preserveScroll: true },
        );

    const confirmPending = () =>
        router.post(confirmOrder.url(order.id), {}, { preserveScroll: true });

    const cancel = () => {
        if (
            confirm(
                `Cancel order #${order.order_number}? Its reserved stock goes back on the shelf.`,
            )
        ) {
            router.post(
                cancelOrder.url(order.id),
                {},
                { preserveScroll: true },
            );
        }
    };

    return (
        <>
            <Head title={`Order #${order.order_number}`} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="grid gap-2">
                        <Heading
                            title={`Order #${order.order_number}`}
                            description={`${order.tracking_code ? `${order.tracking_code} · ` : ''}Placed ${new Date(order.created_at).toLocaleString()}${order.created_by ? ` by ${order.created_by}` : ` via ${order.source.toLowerCase()}`}`}
                        />
                        <OrderBadges
                            status={order.status}
                            paymentStatus={order.payment_status}
                            fulfillmentStatus={order.fulfillment_status}
                        />
                    </div>

                    {/* On phones these live in the sticky action bar below. */}
                    <div className="hidden flex-wrap gap-2 md:flex">
                        <ShareOrderButtons
                            url={share.url}
                            whatsappUrl={share.whatsapp_url}
                        />
                        {actions.can_edit_items && (
                            <Button variant="outline" asChild>
                                <Link href={editOrderItems(order.id)}>
                                    <Pencil className="mr-2 size-4" />
                                    Edit items
                                </Link>
                            </Button>
                        )}
                        {actions.can_confirm && (
                            <Button onClick={confirmPending}>
                                <ThumbsUp className="mr-2 size-4" />
                                Confirm order
                            </Button>
                        )}
                        {actions.can_mark_paid && (
                            <Button
                                variant={
                                    actions.can_confirm ? 'outline' : 'default'
                                }
                                onClick={() => recordPayment('paid')}
                            >
                                <CircleCheck className="mr-2 size-4" />
                                Mark as paid
                            </Button>
                        )}
                        {actions.can_mark_failed && (
                            <Button
                                variant="outline"
                                onClick={() => recordPayment('failed')}
                            >
                                <CircleX className="mr-2 size-4" />
                                Payment failed
                            </Button>
                        )}
                        {actions.can_cancel && (
                            <Button variant="outline" onClick={cancel}>
                                <Ban className="mr-2 size-4 text-destructive" />
                                Cancel order
                            </Button>
                        )}
                    </div>
                </div>

                {order.status === 'pending' && order.expires_at && (
                    <p className="border bg-muted/40 p-3 text-sm">
                        Waiting for payment or your confirmation. If it is not
                        paid or confirmed by{' '}
                        {new Date(order.expires_at).toLocaleString()}, this
                        order is cancelled automatically and its stock released.
                    </p>
                )}

                <PaymentRequestPanel
                    orderId={order.id}
                    total={order.total}
                    canRequest={actions.can_request_payment}
                    request={paymentRequest}
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Fulfillment</CardTitle>
                        <CardDescription>
                            {order.payment_status === 'paid'
                                ? 'Paid. Move it along one step at a time; it completes when delivered.'
                                : order.status === 'confirmed'
                                  ? 'Confirmed, to be paid on delivery. It completes once delivered and marked as paid.'
                                  : 'Fulfillment starts once the order is paid or you confirm it.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <FulfillmentProgress
                            current={order.fulfillment_status}
                        />
                        {awaitingPayment && (
                            <p className="text-sm text-muted-foreground">
                                {actions.can_confirm
                                    ? 'Confirm the order to start preparing it now (for pay on delivery), or mark it as paid once the customer pays.'
                                    : actions.can_mark_paid
                                      ? 'Use "Mark as paid" above when the customer pays.'
                                      : 'This order has not been paid yet.'}
                            </p>
                        )}
                        {actions.next_fulfillment_step && (
                            <Button
                                className="justify-self-start"
                                onClick={() =>
                                    advance(
                                        actions.next_fulfillment_step!.value,
                                    )
                                }
                            >
                                Mark as{' '}
                                {actions.next_fulfillment_step.label.toLowerCase()}
                            </Button>
                        )}
                    </CardContent>
                </Card>

                <OrderPayments payments={payments} />

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Items</CardTitle>
                            <CardDescription>
                                Prices as they were when the order was placed.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-3 text-sm">
                            <ul className="divide-y">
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
                            <div className="grid gap-1 border-t pt-3">
                                <Row label="Subtotal">
                                    {money(order.subtotal)}
                                </Row>
                                {Number(order.discount) > 0 && (
                                    <Row label="Discount">
                                        −{money(order.discount)}
                                    </Row>
                                )}
                                {order.coupon && (
                                    <Row label={`Coupon ${order.coupon.code}`}>
                                        −{money(order.coupon_discount)}
                                    </Row>
                                )}
                                {Number(order.tax) > 0 && (
                                    <Row label="Tax">{money(order.tax)}</Row>
                                )}
                                <div className="flex justify-between pt-2 text-base font-semibold">
                                    <span>Total</span>
                                    <span>{money(order.total)}</span>
                                </div>
                            </div>
                            {(order.coupon || actions.can_change_coupon) && (
                                <CouponField
                                    appliedCode={order.coupon?.code ?? null}
                                    discount={money(order.coupon_discount)}
                                    applyAction={storeOrderCoupon.form(
                                        order.id,
                                    )}
                                    removeAction={destroyOrderCoupon.form(
                                        order.id,
                                    )}
                                    canChange={actions.can_change_coupon}
                                />
                            )}
                        </CardContent>
                    </Card>

                    <div className="grid content-start gap-6">
                        <Card>
                            <CardHeader>
                                <CardTitle>Customer</CardTitle>
                            </CardHeader>
                            <CardContent className="text-sm">
                                {order.customer ? (
                                    <Link
                                        href={customersShow(order.customer.id)}
                                        className="grid gap-1 hover:underline"
                                    >
                                        <span className="font-medium">
                                            {order.customer.name}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {order.customer.phone}
                                        </span>
                                    </Link>
                                ) : (
                                    <span className="text-muted-foreground">
                                        No customer
                                    </span>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="flex-row items-center justify-between">
                                <CardTitle>Delivery</CardTitle>
                                {actions.can_update && (
                                    <EditDeliveryDialog
                                        orderId={order.id}
                                        delivery={order}
                                    />
                                )}
                            </CardHeader>
                            <CardContent className="grid gap-1 text-sm">
                                <p>{order.delivery_address || '—'}</p>
                                <p className="text-muted-foreground">
                                    {[
                                        order.delivery_city,
                                        order.delivery_region,
                                    ]
                                        .filter(Boolean)
                                        .join(', ')}
                                </p>
                                {order.delivery_landmark && (
                                    <p className="text-muted-foreground">
                                        Near {order.delivery_landmark}
                                    </p>
                                )}
                                {order.notes && (
                                    <p className="pt-2">{order.notes}</p>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Payment</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-1 text-sm">
                                <p>{order.payment_method}</p>
                                {order.paid_at && (
                                    <p className="text-muted-foreground">
                                        Paid{' '}
                                        {new Date(
                                            order.paid_at,
                                        ).toLocaleString()}
                                    </p>
                                )}
                                {order.completed_at && (
                                    <p className="text-muted-foreground">
                                        Completed{' '}
                                        {new Date(
                                            order.completed_at,
                                        ).toLocaleString()}
                                    </p>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Stock movements</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ul className="divide-y text-sm">
                                    {stockMovements.map((movement) => (
                                        <li
                                            key={movement.id}
                                            className="flex justify-between gap-4 py-1.5"
                                        >
                                            <span>
                                                {movement.type}
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    · {movement.product}
                                                </span>
                                            </span>
                                            <span
                                                className={cn(
                                                    'tabular-nums',
                                                    movement.quantity > 0
                                                        ? 'text-emerald-600 dark:text-emerald-400'
                                                        : 'text-destructive',
                                                )}
                                            >
                                                {movement.quantity > 0
                                                    ? `+${movement.quantity}`
                                                    : movement.quantity}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>

            <OrderMobileActions
                orderNumber={order.order_number}
                actions={actions}
                share={share}
                editItemsHref={editOrderItems(order.id)}
                onConfirm={confirmPending}
                onMarkPaid={() => recordPayment('paid')}
                onMarkFailed={() => recordPayment('failed')}
                onAdvance={advance}
                onCancel={cancel}
            />
        </>
    );
}

function Row({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="flex justify-between">
            <span className="text-muted-foreground">{label}</span>
            <span>{children}</span>
        </div>
    );
}
