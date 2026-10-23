import { Head, Link, router } from '@inertiajs/react';
import { Eye, Plus } from 'lucide-react';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import { MobileFab } from '@/components/mobile/mobile-fab';
import OrderListCard from '@/components/orders/order-list-card';
import { OrderBadges } from '@/components/orders/order-status-badges';
import type { Option, OrderListItem } from '@/components/orders/types';
import { Button } from '@/components/ui/button';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { useCan } from '@/lib/can';
import { useMoney } from '@/lib/money';
import {
    create as ordersCreate,
    index as ordersIndex,
    show as ordersShow,
} from '@/routes/orders';

interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

interface Props {
    orders: PaginatedData<OrderListItem>;
    filters: Record<string, string>;
    statusOptions: Option[];
    paymentStatusOptions: Option[];
    fulfillmentStatusOptions: Option[];
}

export default function OrdersIndex({
    orders,
    filters,
    statusOptions,
    paymentStatusOptions,
    fulfillmentStatusOptions,
}: Props) {
    const can = useCan();
    const money = useMoney();

    const applyFilter = (key: string, value: string) => {
        router.get(
            ordersIndex.url(),
            { ...filters, [key]: value || undefined, page: undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const columns = [
        {
            header: 'Order',
            render: (order: OrderListItem) => (
                <div className="min-w-0">
                    <p className="font-medium">
                        #{order.order_number}
                        {order.tracking_code && (
                            <span className="ml-2 font-mono text-xs font-normal text-muted-foreground">
                                {order.tracking_code}
                            </span>
                        )}
                    </p>
                    <p className="truncate text-xs text-muted-foreground">
                        {order.customer
                            ? `${order.customer.name} · ${order.customer.phone}`
                            : 'No customer'}
                    </p>
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Status',
            render: (order: OrderListItem) => (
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
            render: (order: OrderListItem) => (
                <div className="text-sm">
                    <p className="font-medium">{money(order.total)}</p>
                    <p className="text-xs text-muted-foreground">
                        {order.payment_method}
                    </p>
                </div>
            ),
            className: 'w-44',
        },
        {
            header: 'Placed',
            render: (order: OrderListItem) => (
                <span className="text-sm text-muted-foreground">
                    {new Date(order.created_at).toLocaleString()}
                </span>
            ),
            className: 'w-44',
        },
    ];

    const filterSelect = (key: string, label: string, options: Option[]) => (
        <NativeSelect
            aria-label={label}
            className="shrink-0"
            value={filters[key] ?? ''}
            onChange={(event) => applyFilter(key, event.target.value)}
        >
            <NativeSelectOption value="">{label}</NativeSelectOption>
            {options.map((option) => (
                <NativeSelectOption key={option.value} value={option.value}>
                    {option.label}
                </NativeSelectOption>
            ))}
        </NativeSelect>
    );

    return (
        <>
            <Head title="Orders" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4 md:gap-6">
                {/* On phones the top bar carries the title and the floating button the action. */}
                <div className="hidden flex-wrap items-start justify-between gap-4 md:flex">
                    <Heading
                        title="Orders"
                        description="Orders you take for your customers."
                    />

                    {can('orders:create') && (
                        <Button asChild>
                            <Link href={ordersCreate()}>
                                <Plus className="mr-2 size-4" />
                                New order
                            </Link>
                        </Button>
                    )}
                </div>

                <div className="-mx-4 flex gap-2 overflow-x-auto px-4 md:mx-0 md:flex-wrap md:overflow-visible md:px-0">
                    {filterSelect('status', 'Any status', statusOptions)}
                    {filterSelect(
                        'payment_status',
                        'Any payment',
                        paymentStatusOptions,
                    )}
                    {filterSelect(
                        'fulfillment_status',
                        'Any fulfillment',
                        fulfillmentStatusOptions,
                    )}
                </div>

                <DataTableWithSearch
                    data={orders}
                    columns={columns}
                    searchPlaceholder="Order number, tracking code, customer name or phone..."
                    searchUrl={ordersIndex.url()}
                    itemLabel="orders"
                    renderMobileItem={(order: OrderListItem) => (
                        <OrderListCard order={order} money={money} />
                    )}
                    renderActions={(order: OrderListItem) => (
                        <Button
                            variant="ghost"
                            size="icon-xs"
                            title="View"
                            asChild
                        >
                            <Link href={ordersShow(order.id)}>
                                <Eye className="size-4" />
                            </Link>
                        </Button>
                    )}
                />

                {can('orders:create') && (
                    <MobileFab
                        href={ordersCreate()}
                        icon={Plus}
                        label="New order"
                    />
                )}
            </div>
        </>
    );
}

OrdersIndex.layout = {
    breadcrumbs: [{ title: 'Orders', href: ordersIndex() }],
};
