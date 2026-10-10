import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { OrderBadges } from '@/components/orders/order-status-badges';
import type { OrderListItem } from '@/components/orders/types';
import { show as ordersShow } from '@/routes/orders';

/**
 * One order in the phone list: the whole card opens it, with what staff scan for first —
 * number, customer, total and where it stands.
 */
export default function OrderListCard({
    order,
    money,
}: {
    order: OrderListItem;
    money: (amount: string) => string;
}) {
    return (
        <Link
            href={ordersShow(order.id)}
            prefetch
            className="flex items-center gap-3 rounded-xl border bg-card p-4 active:bg-muted"
        >
            <div className="grid min-w-0 flex-1 gap-2">
                <div className="flex items-baseline justify-between gap-3">
                    <p className="font-semibold">
                        #{order.order_number}
                        {order.tracking_code && (
                            <span className="ml-2 font-mono text-xs font-normal text-muted-foreground">
                                {order.tracking_code}
                            </span>
                        )}
                    </p>
                    <p className="font-semibold tabular-nums">
                        {money(order.total)}
                    </p>
                </div>
                <div className="flex items-baseline justify-between gap-3 text-sm text-muted-foreground">
                    <p className="truncate">
                        {order.customer?.name ?? 'No customer'}
                    </p>
                    <p className="shrink-0 text-xs">
                        {new Date(order.created_at).toLocaleDateString(
                            undefined,
                            {
                                day: 'numeric',
                                month: 'short',
                                hour: 'numeric',
                                minute: '2-digit',
                            },
                        )}
                    </p>
                </div>
                <OrderBadges
                    status={order.status}
                    paymentStatus={order.payment_status}
                    fulfillmentStatus={order.fulfillment_status}
                />
            </div>
            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
        </Link>
    );
}
