import { Head, Link } from '@inertiajs/react';
import { CircleAlert, Eye } from 'lucide-react';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import { PaymentBadges } from '@/components/payments/payment-badges';
import PaymentFilters from '@/components/payments/payment-filters';
import PaymentListCard from '@/components/payments/payment-list-card';
import type {
    Option,
    Paginated,
    PaymentListItem,
} from '@/components/payments/types';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import {
    index as paymentsIndex,
    show as paymentsShow,
} from '@/routes/payments';

interface Props {
    payments: Paginated<PaymentListItem>;
    filters: Record<string, string>;
    refundsOutstanding: number;
    statusOptions: Option[];
    methodOptions: Option[];
    refundOptions: Option[];
}

export default function PaymentsIndex({
    payments,
    filters,
    refundsOutstanding,
    statusOptions,
    methodOptions,
    refundOptions,
}: Props) {
    const columns = [
        {
            header: 'Payment',
            render: (payment: PaymentListItem) => (
                <div className="min-w-0">
                    <p className="font-medium">
                        {payment.order
                            ? `Order #${payment.order.order_number}`
                            : '—'}
                    </p>
                    <p className="truncate text-xs text-muted-foreground">
                        {payment.order?.customer?.name ?? 'No customer'} ·{' '}
                        <span className="font-mono">{payment.reference}</span>
                    </p>
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Status',
            render: (payment: PaymentListItem) => (
                <PaymentBadges payment={payment} />
            ),
            showOnMobile: true,
        },
        {
            header: 'Amount',
            render: (payment: PaymentListItem) => (
                <div className="text-sm">
                    <p className="font-medium">
                        {formatMoney(payment.amount, payment.currency)}
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {payment.method ?? 'Paystack'}
                    </p>
                </div>
            ),
            className: 'w-40',
        },
        {
            header: 'Started',
            render: (payment: PaymentListItem) => (
                <span className="text-sm text-muted-foreground">
                    {new Date(payment.created_at).toLocaleString()}
                </span>
            ),
            className: 'w-44',
        },
    ];

    return (
        <>
            <Head title="Payments" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4 md:gap-6">
                {/* On phones the top bar carries the title. */}
                <div className="hidden md:block">
                    <Heading
                        title="Payments"
                        description="Online payments your customers made from their order links."
                    />
                </div>

                {refundsOutstanding > 0 && filters.refund !== 'outstanding' && (
                    <Link
                        href={paymentsIndex({
                            query: { refund: 'outstanding' },
                        })}
                        className="flex items-center gap-2 rounded-lg border border-destructive/40 bg-destructive/5 p-3 text-sm"
                    >
                        <CircleAlert className="size-4 shrink-0 text-destructive" />
                        <span>
                            <span className="font-medium">
                                {refundsOutstanding}{' '}
                                {refundsOutstanding === 1
                                    ? 'payment needs'
                                    : 'payments need'}{' '}
                                a refund.
                            </span>{' '}
                            The money arrived but couldn't be applied to its
                            order.
                        </span>
                    </Link>
                )}

                <PaymentFilters
                    url={paymentsIndex.url()}
                    filters={filters}
                    selects={[
                        {
                            key: 'status',
                            label: 'Any status',
                            options: statusOptions,
                        },
                        {
                            key: 'method',
                            label: 'Any method',
                            options: methodOptions,
                        },
                        {
                            key: 'refund',
                            label: 'Any refund',
                            options: refundOptions,
                        },
                    ]}
                />

                <DataTableWithSearch
                    data={payments}
                    columns={columns}
                    searchPlaceholder="Reference or order number..."
                    searchUrl={paymentsIndex.url()}
                    itemLabel="payments"
                    renderMobileItem={(payment: PaymentListItem) => (
                        <PaymentListCard
                            payment={payment}
                            href={paymentsShow(payment.id)}
                        />
                    )}
                    renderActions={(payment: PaymentListItem) => (
                        <Button
                            variant="ghost"
                            size="icon-xs"
                            title="View"
                            asChild
                        >
                            <Link href={paymentsShow(payment.id)}>
                                <Eye className="size-4" />
                            </Link>
                        </Button>
                    )}
                />
            </div>
        </>
    );
}

PaymentsIndex.layout = {
    breadcrumbs: [{ title: 'Payments', href: paymentsIndex() }],
};
