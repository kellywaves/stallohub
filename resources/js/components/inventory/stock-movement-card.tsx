import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { show as ordersShow } from '@/routes/orders';
import { edit as productsEdit } from '@/routes/products';

export type StockMovement = {
    id: string;
    type: string;
    type_label: string;
    quantity: number;
    product: { id: string; name: string; deleted: boolean };
    variation: string | null;
    reference: { type: 'order'; id: string; label: string } | null;
    notes: string | null;
    by: string | null;
    created_at: string;
};

/** A stock change as +5 (green) or −2 (red). */
export function QuantityChange({
    quantity,
    className,
}: {
    quantity: number;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'font-medium tabular-nums',
                quantity > 0
                    ? 'text-emerald-600 dark:text-emerald-400'
                    : 'text-destructive',
                className,
            )}
        >
            {quantity > 0 ? `+${quantity}` : quantity}
        </span>
    );
}

/**
 * One stock movement in the phone list. It is a log entry, not a link: the product and the order
 * behind the movement are linked separately.
 */
export default function StockMovementCard({
    movement,
}: {
    movement: StockMovement;
}) {
    return (
        <div className="grid gap-1.5 rounded-xl border bg-card p-4 text-sm">
            <div className="flex items-baseline justify-between gap-3">
                {movement.product.deleted ? (
                    <p className="truncate font-medium text-muted-foreground">
                        {movement.product.name} (deleted)
                    </p>
                ) : (
                    <Link
                        href={productsEdit(movement.product.id)}
                        className="truncate font-medium underline-offset-4 hover:underline"
                    >
                        {movement.product.name}
                    </Link>
                )}
                <QuantityChange
                    quantity={movement.quantity}
                    className="shrink-0 text-base"
                />
            </div>
            <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                <Badge variant="outline">{movement.type_label}</Badge>
                {movement.variation && <span>{movement.variation}</span>}
            </div>
            {(movement.reference || movement.notes) && (
                <p className="text-muted-foreground">
                    {movement.reference && (
                        <Link
                            href={ordersShow(movement.reference.id)}
                            className="font-medium text-foreground underline underline-offset-4"
                        >
                            {movement.reference.label}
                        </Link>
                    )}
                    {movement.reference && movement.notes && ' · '}
                    {movement.notes}
                </p>
            )}
            <p className="text-xs text-muted-foreground">
                {new Date(movement.created_at).toLocaleString(undefined, {
                    day: 'numeric',
                    month: 'short',
                    hour: 'numeric',
                    minute: '2-digit',
                })}{' '}
                · {movement.by ?? 'System'}
            </p>
        </div>
    );
}
