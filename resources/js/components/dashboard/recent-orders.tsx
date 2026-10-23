import { Link } from "@inertiajs/react";
import { ArrowUpRight } from "lucide-react";
import { OrderBadges } from "@/components/orders/order-status-badges";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { formatMoney } from "@/lib/money";
import { index as ordersIndex, show as ordersShow } from "@/routes/orders";
import type { RecentOrderItem } from "@/types/dashboard";

interface RecentOrdersProps {
    orders: RecentOrderItem[];
    currency?: string;
}

export function RecentOrders({ orders, currency = "GHS" }: RecentOrdersProps) {
    return (
        <Card className="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="flex flex-row items-center justify-between pb-3">
                <div>
                    <CardTitle className="text-base font-semibold">
                        Recent Orders
                    </CardTitle>
                    <CardDescription className="text-xs">
                        Latest incoming and processed shop orders
                    </CardDescription>
                </div>
                <Link
                    href={ordersIndex.url()}
                    className="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    <span>View all</span>
                    <ArrowUpRight className="size-3.5" />
                </Link>
            </CardHeader>
            <CardContent className="pt-0">
                {orders.length === 0 ? (
                    <div className="flex h-32 items-center justify-center text-xs text-muted-foreground">
                        No orders recorded yet.
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-xs">
                            <thead className="border-b border-sidebar-border/60 text-muted-foreground">
                                <tr>
                                    <th className="py-2 pr-3 font-medium">Order</th>
                                    <th className="py-2 pr-3 font-medium">Customer</th>
                                    <th className="py-2 pr-3 font-medium">Status</th>
                                    <th className="py-2 pr-3 font-medium">Items</th>
                                    {orders[0]?.total !== null && (
                                        <th className="py-2 pr-3 text-right font-medium">Total</th>
                                    )}
                                    <th className="py-2 text-right font-medium">Action</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-sidebar-border/40">
                                {orders.map((order) => (
                                    <tr
                                        key={order.id}
                                        className="group transition-colors hover:bg-muted/30"
                                    >
                                        <td className="py-2.5 pr-3">
                                            <Link
                                                href={ordersShow.url({ order: order.id })}
                                                className="font-mono font-semibold text-primary hover:underline"
                                            >
                                                #{order.order_number}
                                            </Link>
                                            <div className="text-[11px] text-muted-foreground">
                                                {order.payment_method}
                                            </div>
                                        </td>
                                        <td className="py-2.5 pr-3">
                                            <div className="font-medium text-foreground">
                                                {order.customer?.name ?? "Guest customer"}
                                            </div>
                                            {order.customer?.phone && (
                                                <div className="text-[11px] text-muted-foreground">
                                                    {order.customer.phone}
                                                </div>
                                            )}
                                        </td>
                                        <td className="py-2.5 pr-3">
                                            <OrderBadges
                                                status={order.status}
                                                paymentStatus={order.payment_status}
                                                fulfillmentStatus={
                                                    order.fulfillment_status
                                                }
                                            />
                                        </td>
                                        <td className="py-2.5 pr-3 text-muted-foreground">
                                            {order.items_count} item{order.items_count === 1 ? "" : "s"}
                                        </td>
                                        {order.total !== null && (
                                            <td className="py-2.5 pr-3 text-right font-semibold text-foreground">
                                                {formatMoney(order.total, currency)}
                                            </td>
                                        )}
                                        <td className="py-2.5 text-right">
                                            <Link
                                                href={ordersShow.url({ order: order.id })}
                                                className="inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:underline"
                                            >
                                                <span>View</span>
                                                <ArrowUpRight className="size-3" />
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
