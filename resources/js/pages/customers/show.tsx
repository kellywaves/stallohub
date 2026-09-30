import { Head, Link, setLayoutProps } from "@inertiajs/react";
import { Pencil, Plus } from "lucide-react";
import CustomerFormDialog from "@/components/customers/customer-form-dialog";
import type { Customer } from "@/components/customers/types";
import Heading from "@/components/heading";
import { OrderBadges } from "@/components/orders/order-status-badges";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { useCan } from "@/lib/can";
import { useMoney } from "@/lib/money";
import {
    index as customersIndex,
    show as customersShow,
} from "@/routes/customers";
import { create as ordersCreate, show as ordersShow } from "@/routes/orders";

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
            { title: "Customers", href: customersIndex() },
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
                    <div className="flex gap-2">
                        {can("customers:update") && (
                            <CustomerFormDialog customer={customer}>
                                <Button variant="outline">
                                    <Pencil className="mr-2 size-4" />
                                    Edit
                                </Button>
                            </CustomerFormDialog>
                        )}
                        {can("orders:create") && (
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
                                    .join(", ")}
                            />
                            <Detail
                                label="Landmark"
                                value={customer.landmark}
                            />
                            <Detail label="Notes" value={customer.notes} />
                        </CardContent>
                    </Card>

                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Orders</CardTitle>
                            <CardDescription>
                                {stats.orders_count}{" "}
                                {stats.orders_count === 1 ? "order" : "orders"}{" "}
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
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3 text-sm hover:bg-muted/50"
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
                                    <OrderBadges
                                        status={order.status}
                                        paymentStatus={order.payment_status}
                                        fulfillmentStatus={
                                            order.fulfillment_status
                                        }
                                    />
                                    <span className="font-medium">
                                        {money(order.total)}
                                    </span>
                                </Link>
                            ))}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

function Detail({ label, value }: { label: string; value: string | null }) {
    return (
        <div className="grid grid-cols-3 gap-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="col-span-2 break-words">{value || "—"}</dd>
        </div>
    );
}
