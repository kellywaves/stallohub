import { Head, Link } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import type { Option } from '@/components/orders/types';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import { show as adminBusinessesShow } from '@/routes/admin/businesses';
import { index as subscriptionPaymentsIndex } from '@/routes/admin/subscription-payments';

interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

interface SubscriptionPayment {
    id: string;
    receipt_number: string;
    amount: string;
    currency: string;
    months: number;
    covers_from: string | null;
    covers_until: string | null;
    method: string;
    reference: string | null;
    note: string | null;
    paid_on: string;
    business: { id: string; name: string; slug: string };
    recorder: string | null;
}

interface Props {
    payments: Paginated<SubscriptionPayment>;
    filters: Record<string, string>;
    methodOptions: Option[];
}

export default function AdminSubscriptionPaymentsIndex({
    payments,
    filters,
    methodOptions,
}: Props) {
    const columns = [
        {
            header: 'Receipt',
            render: (payment: SubscriptionPayment) => (
                <div className="min-w-0">
                    <p className="font-medium">{payment.receipt_number}</p>
                    {payment.reference && (
                        <p className="truncate text-xs text-muted-foreground">
                            {payment.reference}
                        </p>
                    )}
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Business',
            render: (payment: SubscriptionPayment) => (
                <span className="text-sm">{payment.business.name}</span>
            ),
            showOnMobile: true,
        },
        {
            header: 'Amount',
            render: (payment: SubscriptionPayment) => (
                <div className="text-sm">
                    <p className="font-medium">
                        {formatMoney(payment.amount, payment.currency)}
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {payment.months}{' '}
                        {payment.months === 1 ? 'month' : 'months'}
                    </p>
                </div>
            ),
        },
        {
            header: 'Method',
            render: (payment: SubscriptionPayment) => (
                <span className="text-sm text-muted-foreground">
                    {payment.method}
                </span>
            ),
        },
        {
            header: 'Paid on',
            render: (payment: SubscriptionPayment) => (
                <span className="text-sm text-muted-foreground">
                    {new Date(payment.paid_on).toLocaleDateString()}
                </span>
            ),
        },
        {
            header: 'Recorded by',
            render: (payment: SubscriptionPayment) => (
                <span className="text-sm text-muted-foreground">
                    {payment.recorder ?? 'Unknown'}
                </span>
            ),
        },
    ];

    return (
        <>
            <Head title="Subscription payments" />
            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
                <Heading
                    title="Subscription payments"
                    description="Monthly business fees recorded across the platform."
                />
                <DataTableWithSearch
                    filters={[
                        {
                            key: 'method',
                            label: 'Method',
                            value: filters.method ?? null,
                            options: methodOptions,
                        },
                    ]}
                    data={payments}
                    columns={columns}
                    searchPlaceholder="Business, reference, note or recorder..."
                    searchUrl={subscriptionPaymentsIndex.url()}
                    itemLabel="subscription payments"
                    renderActions={(payment: SubscriptionPayment) => (
                        <Button
                            variant="ghost"
                            size="icon-xs"
                            title={`View ${payment.business.name}`}
                            asChild
                        >
                            <Link href={adminBusinessesShow(payment.business.slug)}>
                                <Eye className="size-4" />
                            </Link>
                        </Button>
                    )}
                />
            </div>
        </>
    );
}

AdminSubscriptionPaymentsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Subscription payments',
            href: subscriptionPaymentsIndex(),
        },
    ],
};
