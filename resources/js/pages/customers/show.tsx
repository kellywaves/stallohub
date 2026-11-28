import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import CustomerContactButtons from '@/components/customers/customer-contact-buttons';
import CustomerFormDialog from '@/components/customers/customer-form-dialog';
import type { Customer } from '@/components/customers/types';
import Heading from '@/components/heading';
import { MobileActionBar } from '@/components/mobile/mobile-action-bar';
import { OrderBadges } from '@/components/orders/order-status-badges';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useCan } from '@/lib/can';
import { useMoney } from '@/lib/money';
import {
    index as customersIndex,
    show as customersShow,
} from '@/routes/customers';
import { create as ordersCreate, show as ordersShow } from '@/routes/orders';

type CustomerOrder = {
    id: string;
    order_number: number;
    total: string;
    created_at: string;
    status: string;
    payment_status: string;
    fulfillment_status: string;
};

interface Props {
    customer: Customer;
    orders: CustomerOrder[];
    stats: { orders_count: number; total_paid: string };
}

export default function ShowCustomer({ customer, orders, stats }: Props) {
    const can = useCan();
    const money = useMoney();

    setLayoutProps({
        breadcrumbs: [
            { title: 'Customers', href: customersIndex() },
            { title: customer.name, href: customersShow(customer.id) },
        ],
    });

    return (
        <>
            <Head title={customer.name} />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={customer.name}
                        description={customer.phone}
                    />
                    {/* On phones these live in the sticky action bar below. */}
                    <div className="hidden gap-2 md:flex">
                        {can('customers:update') && (
                            <CustomerFormDialog customer={customer}>
                                <Button variant="outline">
                                    <Pencil className="mr-2 size-4" />
                                    Edit
                                </Button>
                            </CustomerFormDialog>
                        )}
                        {can('orders:create') && (
                            <Button asChild>
                                <Link
                                    href={ordersCreate({
                                        query: { customer: customer.id },
                                    })}
                                >
                                    <Plus className="mr-2 size-4" />
                                    New order
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                <div className="grid gap-3 md:hidden">
                    <CustomerContactButtons phone={customer.phone} />
                    <dl className="grid grid-cols-2 gap-2">
                        <Stat
                            label={
                                stats.orders_count === 1 ? 'Order' : 'Orders'
                            }
                            value={String(stats.orders_count)}
                        />
                        <Stat label="Paid" value={money(stats.total_paid)} />
                    </dl>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card>
                        <CardHeader>
                            <CardTitle>Details</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-2 text-sm">
                            <Detail label="Email" value={customer.email} />
                            <Detail label="Address" value={customer.address} />
                            <Detail
                                label="City"
                                value={[customer.city, customer.region]
                                    .filter(Boolean)
                                    .join(', ')}
                            />
                            <Detail
                                label="Landmark"
                                value={customer.landmark}
                            />
                            <Detail label="Notes" value={customer.notes} />
                            <Detail
                                label="Promotional texts"
                                value={
                                    customer.receives_promotions === false
                                        ? 'Opted out'
                                        : 'Yes'
                                }
                            />
                        </CardContent>
                    </Card>

                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Orders</CardTitle>
                            <CardDescription>
                                {stats.orders_count}{' '}
                                {stats.orders_count === 1 ? 'order' : 'orders'}{' '}
                                · {money(stats.total_paid)} paid
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-2">
                            {orders.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    No orders yet.
                                </p>
                            )}
                            {orders.map((order) => (
                                <Link
                                    key={order.id}
                                    href={ordersShow(order.id)}
                                    className="grid grid-cols-[1fr_auto] items-center gap-2 rounded-lg border p-3 text-sm hover:bg-muted/50 active:bg-muted md:flex md:flex-wrap md:justify-between"
                                >
                                    <div>
                                        <p className="font-medium">
                                            #{order.order_number}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {new Date(
                                                order.created_at,
                                            ).toLocaleDateString()}
                                        </p>
                                    </div>
                                    {/* Phones: number and total on one line, badges below. */}
                                    <div className="order-last col-span-2 md:order-none">
                                        <OrderBadges
                                            status={order.status}
                                            paymentStatus={order.payment_status}
                                            fulfillmentStatus={
                                                order.fulfillment_status
                                            }
                                        />
                                    </div>
                                    <span className="justify-self-end font-medium">
                                        {money(order.total)}
                                    </span>
                                </Link>
                            ))}
                        </CardContent>
                    </Card>
                </div>
            </div>

            {(can('customers:update') || can('orders:create')) && (
                <MobileActionBar>
                    {can('customers:update') && (
                        <CustomerFormDialog customer={customer}>
                            <Button
                                variant="outline"
                                size="lg"
                                className={
                                    can('orders:create') ? undefined : 'flex-1'
                                }
                            >
                                <Pencil className="size-4" />
                                Edit
                            </Button>
                        </CustomerFormDialog>
                    )}
                    {can('orders:create') && (
                        <Button asChild size="lg" className="flex-1">
                            <Link
                                href={ordersCreate({
                                    query: { customer: customer.id },
                                })}
                            >
                                <Plus className="size-4" />
                                New order
                            </Link>
                        </Button>
                    )}
                </MobileActionBar>
            )}
        </>
    );
}

function Stat({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-lg border bg-card p-3">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-lg font-semibold tabular-nums">{value}</dd>
        </div>
    );
}

function Detail({ label, value }: { label: string; value: string | null }) {
    return (
        <div className="grid grid-cols-3 gap-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="col-span-2 break-words">{value || '—'}</dd>
        </div>
    );
}
