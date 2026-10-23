import { useState } from "react";
import { Link } from "@inertiajs/react";
import {
    AlertTriangle,
    ArrowRight,
    CheckCircle2,
    Clock,
    Package,
    Plus,
} from "lucide-react";
import { OrderBadges } from "@/components/orders/order-status-badges";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { formatMoney } from "@/lib/money";
import { create as ordersCreate, show as ordersShow } from "@/routes/orders";
import type { ActionQueueData, ActionQueueOrder } from "@/types/dashboard";

interface ActionQueueProps {
    data: ActionQueueData;
    currency?: string;
    canCreateOrder?: boolean;
}

export function ActionQueue({
    data,
    currency = "GHS",
    canCreateOrder = true,
}: ActionQueueProps) {
    const [tab, setTab] = useState<"confirm" | "fulfill" | "expiring">(
        "confirm",
    );

    const toConfirm = data.to_confirm || [];
    const toFulfill = data.to_fulfill || [];
    const expiringSoon = data.expiring_soon || [];

    const activeList: ActionQueueOrder[] =
        tab === "confirm"
            ? toConfirm
            : tab === "fulfill"
              ? toFulfill
              : expiringSoon;

    return (
        <Card className="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="flex flex-col gap-3 pb-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div className="flex items-center gap-2">
                        <CardTitle className="text-base font-semibold">
                            Operations Action Queue
                        </CardTitle>
                        {(toConfirm.length > 0 || expiringSoon.length > 0) && (
                            <Badge
                                variant="destructive"
                                className="h-5 px-1.5 text-[11px]"
                            >
                                {toConfirm.length + expiringSoon.length} urgent
                            </Badge>
                        )}
                    </div>
                    <CardDescription className="text-xs">
                        Orders needing immediate store team attention
                    </CardDescription>
                </div>

                <div className="flex items-center gap-2">
                    {canCreateOrder && (
                        <Button
                            asChild
                            size="sm"
                            className="h-8 gap-1 text-xs"
                        >
                            <Link href={ordersCreate.url()}>
                                <Plus className="size-3.5" />
                                <span>New Order</span>
                            </Link>
                        </Button>
                    )}
                </div>
            </CardHeader>

            <CardContent className="space-y-3 pt-0">
                {/* Tabs */}
                <div className="flex flex-wrap items-center gap-1.5 border-b border-sidebar-border/60 pb-2">
                    <button
                        type="button"
                        onClick={() => setTab("confirm")}
                        className={`flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-all ${
                            tab === "confirm"
                                ? "bg-primary text-primary-foreground shadow-xs"
                                : "text-muted-foreground hover:bg-muted hover:text-foreground"
                        }`}
                    >
                        <Clock className="size-3.5" />
                        <span>To Confirm</span>
                        <span className="ml-1 rounded-full bg-primary-foreground/20 px-1.5 py-0.2 text-[10px]">
                            {toConfirm.length}
                        </span>
                    </button>

                    <button
                        type="button"
                        onClick={() => setTab("fulfill")}
                        className={`flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-all ${
                            tab === "fulfill"
                                ? "bg-primary text-primary-foreground shadow-xs"
                                : "text-muted-foreground hover:bg-muted hover:text-foreground"
                        }`}
                    >
                        <Package className="size-3.5" />
                        <span>To Prepare & Dispatch</span>
                        <span className="ml-1 rounded-full bg-primary-foreground/20 px-1.5 py-0.2 text-[10px]">
                            {toFulfill.length}
                        </span>
                    </button>

                    <button
                        type="button"
                        onClick={() => setTab("expiring")}
                        className={`flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-all ${
                            tab === "expiring"
                                ? "bg-primary text-primary-foreground shadow-xs"
                                : "text-muted-foreground hover:bg-muted hover:text-foreground"
                        }`}
                    >
                        <AlertTriangle className="size-3.5 text-amber-500" />
                        <span>Expiring Soon (&lt;6h)</span>
                        <span className="ml-1 rounded-full bg-primary-foreground/20 px-1.5 py-0.2 text-[10px]">
                            {expiringSoon.length}
                        </span>
                    </button>
                </div>

                {/* List */}
                {activeList.length === 0 ? (
                    <div className="flex h-36 flex-col items-center justify-center gap-1 text-center text-xs text-muted-foreground">
                        <CheckCircle2 className="size-6 text-emerald-500" />
                        <span className="font-medium text-foreground">
                            All clear in this queue
                        </span>
                        <span>No orders currently waiting for this step.</span>
                    </div>
                ) : (
                    <div className="divide-y divide-sidebar-border/50">
                        {activeList.map((order) => (
                            <div
                                key={order.id}
                                className="group flex flex-col justify-between gap-2 py-3 sm:flex-row sm:items-center"
                            >
                                <div className="space-y-1">
                                    <div className="flex items-center gap-2">
                                        <Link
                                            href={ordersShow.url({ order: order.id })}
                                            className="font-mono text-xs font-semibold text-primary hover:underline"
                                        >
                                            #{order.order_number}
                                        </Link>
                                        {order.tracking_code && (
                                            <span className="text-[11px] text-muted-foreground">
                                                ({order.tracking_code})
                                            </span>
                                        )}
                                        <OrderBadges
                                            status={order.status}
                                            paymentStatus={order.payment_status}
                                            fulfillmentStatus={
                                                order.fulfillment_status
                                            }
                                        />
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        <span>Customer: </span>
                                        <span className="font-medium text-foreground">
                                            {order.customer?.name ?? "Guest customer"}
                                        </span>
                                        {order.customer?.phone && (
                                            <span className="ml-1.5 text-[11px]">
                                                &bull; {order.customer.phone}
                                            </span>
                                        )}
                                    </div>
                                </div>

                                <div className="flex items-center justify-between gap-4 sm:justify-end">
                                    {order.total !== null && (
                                        <div className="text-right">
                                            <span className="text-xs font-semibold text-foreground">
                                                {formatMoney(order.total, currency)}
                                            </span>
                                        </div>
                                    )}
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="h-7 gap-1 text-xs group-hover:border-primary group-hover:text-primary"
                                    >
                                        <Link href={ordersShow.url({ order: order.id })}>
                                            <span>Manage</span>
                                            <ArrowRight className="size-3" />
                                        </Link>
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
