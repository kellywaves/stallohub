import { Check } from 'lucide-react';
import type { PublicOrder } from '@/components/public-order/types';
import { cn } from '@/lib/utils';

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

export default function OrderTimeline({ order }: { order: PublicOrder }) {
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
