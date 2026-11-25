import { Head } from '@inertiajs/react';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import { OrderBadges } from '@/components/orders/order-status-badges';
import type { Option } from '@/components/orders/types';
import { formatMoney } from '@/lib/money';
import { index as adminOrdersIndex } from '@/routes/admin/orders';

interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

interface PlatformOrder {
    id: string;
    order_number: number;
    tracking_code: string | null;
    total: string;
    created_at: string;
    business: { id: string; name: string; currency: string | null };
    customer: { id: string; name: string; phone: string } | null;
    status: string;
    payment_status: string;
    fulfillment_status: string;
    payment_method: string;
    items_count: number;
}

interface Props {
    orders: Paginated<PlatformOrder>;
    filters: Record<string, string>;
    statusOptions: Option[];
    paymentStatusOptions: Option[];
    fulfillmentStatusOptions: Option[];
}

export default function AdminOrdersIndex({
    orders,
    filters,
    statusOptions,
    paymentStatusOptions,
    fulfillmentStatusOptions,
}: Props) {
    const columns = [
        {
            header: 'Order',
            render: (order: PlatformOrder) => (
                <div className="min-w-0">
                    <p className="font-medium">#{order.order_number}</p>
                    <p className="truncate font-mono text-xs text-muted-foreground">
                        {order.tracking_code ?? order.id}
                    </p>
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Business',
            render: (order: PlatformOrder) => (
                <span className="text-sm">{order.business.name}</span>
            ),
            showOnMobile: true,
        },
        {
            header: 'Customer',
            render: (order: PlatformOrder) => (
                <div className="min-w-0">
                    <p className="truncate text-sm">
                        {order.customer?.name ?? 'Guest'}
                    </p>
                    {order.customer && (
                        <p className="truncate text-xs text-muted-foreground">
                            {order.customer.phone}
                        </p>
                    )}
                </div>
            ),
        },
        {
            header: 'Status',
            render: (order: PlatformOrder) => (
                <OrderBadges
                    status={order.status}
                    paymentStatus={order.payment_status}
                    fulfillmentStatus={order.fulfillment_status}
                />
            ),
            showOnMobile: true,
        },
        {
            header: 'Total',
            render: (order: PlatformOrder) => (
                <span className="text-sm font-medium">
                    {formatMoney(order.total, order.business.currency ?? 'GHS')}
                </span>
            ),
        },
        {
            header: 'Placed',
            render: (order: PlatformOrder) => (
                <span className="text-sm text-muted-foreground">
                    {new Date(order.created_at).toLocaleString()}
                </span>
            ),
        },
    ];

    return (
        <>
            <Head title="All orders" />
            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
                <Heading
                    title="All orders"
                    description="Orders across every business on StalloHub."
                />
                <DataTableWithSearch
                    filters={[
                        {
                            key: 'status',
                            label: 'Status',
                            value: filters.status ?? null,
                            options: statusOptions,
                        },
                        {
                            key: 'payment_status',
                            label: 'Payment',
                            value: filters.payment_status ?? null,
                            options: paymentStatusOptions,
                        },
                        {
                            key: 'fulfillment_status',
                            label: 'Fulfillment',
                            value: filters.fulfillment_status ?? null,
                            options: fulfillmentStatusOptions,
                        },
                    ]}
                    data={orders}
                    columns={columns}
                    searchPlaceholder="Order number, tracking code, customer or business..."
                    searchUrl={adminOrdersIndex.url()}
                    itemLabel="orders"
                />
            </div>
        </>
    );
}

AdminOrdersIndex.layout = {
    breadcrumbs: [{ title: 'All orders', href: adminOrdersIndex() }],
};
