import { Head, Link } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import { PaymentBadges } from '@/components/payments/payment-badges';
import PaymentFilters from '@/components/payments/payment-filters';
import type {
    Option,
    Paginated,
    PaymentListItem,
} from '@/components/payments/types';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import {
    index as adminPaymentsIndex,
    show as adminPaymentsShow,
} from '@/routes/admin/payments';
import { index as paymentEventsIndex } from '@/routes/admin/payment-events';

interface Props {
    payments: Paginated<PaymentListItem>;
    filters: Record<string, string>;
    statusOptions: Option[];
    methodOptions: Option[];
    refundOptions: Option[];
}

export default function AdminPaymentsIndex({
    payments,
    filters,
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
                        {payment.business?.name}
                        {payment.order && ` · #${payment.order.order_number}`}
                    </p>
                    <p className="truncate font-mono text-xs text-muted-foreground">
                        {payment.reference}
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
                        {payment.method ?? payment.status_label}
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
            <Head title="All payments" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="All payments"
                        description="Online payments across every business."
                    />
                    <Button variant="outline" asChild>
                        <Link href={paymentEventsIndex()}>Webhook log</Link>
                    </Button>
                </div>

                <PaymentFilters
                    url={adminPaymentsIndex.url()}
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
                    searchPlaceholder="Reference, Paystack ID or order number..."
                    searchUrl={adminPaymentsIndex.url()}
                    itemLabel="payments"
                    renderActions={(payment: PaymentListItem) => (
                        <Button
                            variant="ghost"
                            size="icon-xs"
                            title="View"
                            asChild
                        >
                            <Link href={adminPaymentsShow(payment.id)}>
                                <Eye className="size-4" />
                            </Link>
                        </Button>
                    )}
                />
            </div>
        </>
    );
}

AdminPaymentsIndex.layout = {
    breadcrumbs: [{ title: 'All payments', href: adminPaymentsIndex() }],
};
