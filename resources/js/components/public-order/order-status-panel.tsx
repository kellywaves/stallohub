import { CheckCircle2, Clock } from 'lucide-react';
import type { PublicOrder } from '@/components/public-order/types';

const progressLabels: Record<string, string> = {
    unfulfilled: 'Order received',
    preparing: 'Being prepared',
    ready: 'Ready',
    assigned: 'Rider assigned',
    picked_up: 'With the rider',
    out_for_delivery: 'On the way',
    delivered: 'Delivered',
};

export default function OrderStatusPanel({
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
