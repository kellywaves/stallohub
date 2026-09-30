import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import type { Customer } from '@/components/customers/types';
import { useInitials } from '@/hooks/use-initials';
import { show as customersShow } from '@/routes/customers';

/**
 * One customer in the phone list: the whole card opens them, showing who they are, where they
 * are and how often they have ordered.
 */
export default function CustomerListCard({ customer }: { customer: Customer }) {
    const getInitials = useInitials();
    const location = [customer.city, customer.region]
        .filter(Boolean)
        .join(', ');
    const orders = customer.orders_count ?? 0;

    return (
        <Link
            href={customersShow(customer.id)}
            prefetch
            className="flex items-center gap-3 rounded-xl border bg-card p-3 active:bg-muted"
        >
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted text-sm font-medium">
                {getInitials(customer.name)}
            </span>
            <div className="grid min-w-0 flex-1 gap-0.5">
                <p className="truncate font-medium">{customer.name}</p>
                <p className="truncate text-sm text-muted-foreground">
                    {customer.phone}
                    {location && ` · ${location}`}
                </p>
            </div>
            <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                {orders} {orders === 1 ? 'order' : 'orders'}
            </span>
            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
        </Link>
    );
}
