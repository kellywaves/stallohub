import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { PaymentBadges } from '@/components/payments/payment-badges';
import type { PaymentListItem } from '@/components/payments/types';
import { formatMoney } from '@/lib/money';

/**
 * One payment in a phone list: the whole card opens it. `href` is passed in because the business
 * and the super-admin lists link to different pages.
 */
export default function PaymentListCard({
    payment,
    href,
}: {
    payment: PaymentListItem;
    href: NonNullable<InertiaLinkProps['href']>;
}) {
    return (
        <Link
            href={href}
            prefetch
            className="flex items-center gap-3 rounded-xl border bg-card p-4 active:bg-muted"
        >
            <div className="grid min-w-0 flex-1 gap-1.5">
                <div className="flex items-baseline justify-between gap-3">
                    <p className="truncate font-medium">
                        {payment.order
                            ? `Order #${payment.order.order_number}`
                            : 'No order'}
                    </p>
                    <p className="shrink-0 font-semibold tabular-nums">
                        {formatMoney(payment.amount, payment.currency)}
                    </p>
                </div>
                <div className="flex items-baseline justify-between gap-3 text-xs text-muted-foreground">
                    <p className="truncate">
                        {payment.business ? `${payment.business.name} · ` : ''}
                        {payment.order?.customer?.name ?? 'No customer'} ·{' '}
                        {payment.method ?? 'Paystack'}
                    </p>
                    <p className="shrink-0">
                        {new Date(payment.created_at).toLocaleDateString(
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
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <PaymentBadges payment={payment} />
                    <span className="truncate font-mono text-xs text-muted-foreground">
                        {payment.reference}
                    </span>
                </div>
            </div>
            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
        </Link>
    );
}
