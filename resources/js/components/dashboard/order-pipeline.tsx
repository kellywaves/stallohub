import { Link } from "@inertiajs/react";
import {
    AlertCircle,
    CheckCircle2,
    Clock,
    PackageCheck,
    Truck,
} from "lucide-react";
import { Badge } from "@/components/ui/badge";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { index as ordersIndex } from "@/routes/orders";
import type { OrderPipelineData } from "@/types/dashboard";

interface OrderPipelineProps {
    data: OrderPipelineData;
}

export function OrderPipeline({ data }: OrderPipelineProps) {
    const statusCounts = data.status || {};
    const paymentCounts = data.payment_status || {};
    const fulfillmentCounts = data.fulfillment_status || {};

    const stages = [
        {
            label: "Awaiting Action",
            count: (statusCounts.pending || 0),
            icon: Clock,
            color: "text-amber-500 bg-amber-500/10 border-amber-500/20",
            href: ordersIndex.url({ query: { status: "pending" } }),
            hint: "Pending confirmation",
        },
        {
            label: "Confirmed",
            count: (statusCounts.confirmed || 0),
            icon: CheckCircle2,
            color: "text-blue-500 bg-blue-500/10 border-blue-500/20",
            href: ordersIndex.url({ query: { status: "confirmed" } }),
            hint: "Accepted by merchant",
        },
        {
            label: "In Fulfillment",
            count:
                (fulfillmentCounts.preparing || 0) +
                (fulfillmentCounts.ready || 0) +
                (fulfillmentCounts.assigned || 0) +
                (fulfillmentCounts.picked_up || 0) +
                (fulfillmentCounts.out_for_delivery || 0),
            icon: Truck,
            color: "text-indigo-500 bg-indigo-500/10 border-indigo-500/20",
            href: ordersIndex.url({ query: { status: "confirmed" } }),
            hint: "Preparing or in transit",
        },
        {
            label: "Delivered & Done",
            count: (statusCounts.completed || 0),
            icon: PackageCheck,
            color: "text-emerald-500 bg-emerald-500/10 border-emerald-500/20",
            href: ordersIndex.url({ query: { status: "completed" } }),
            hint: "Successfully completed",
        },
    ];

    return (
        <Card className="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="flex flex-row items-center justify-between pb-2">
                <div>
                    <CardTitle className="text-base font-semibold">
                        Order Lifecycle Pipeline
                    </CardTitle>
                    <CardDescription className="text-xs">
                        {data.active_orders_count} active orders in progress
                    </CardDescription>
                </div>
                <Link
                    href={ordersIndex.url()}
                    className="text-xs font-medium text-primary hover:underline"
                >
                    View all orders &rarr;
                </Link>
            </CardHeader>
            <CardContent className="pt-2">
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    {stages.map((stage) => {
                        const Icon = stage.icon;
                        return (
                            <Link
                                key={stage.label}
                                href={stage.href}
                                className="group relative flex flex-col justify-between rounded-xl border border-sidebar-border/60 bg-muted/20 p-3.5 transition-all hover:bg-muted/40 hover:border-sidebar-border hover:shadow-xs"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <span className="text-xs font-medium text-muted-foreground group-hover:text-foreground">
                                        {stage.label}
                                    </span>
                                    <div
                                        className={`flex size-7 shrink-0 items-center justify-center rounded-lg border ${stage.color}`}
                                    >
                                        <Icon className="size-4" />
                                    </div>
                                </div>
                                <div className="mt-2 flex items-baseline justify-between">
                                    <span className="text-2xl font-bold tracking-tight text-foreground">
                                        {stage.count}
                                    </span>
                                    <span className="text-[11px] text-muted-foreground">
                                        {stage.hint}
                                    </span>
                                </div>
                            </Link>
                        );
                    })}
                </div>

                <div className="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-sidebar-border/60 pt-3 text-xs text-muted-foreground">
                    <div className="flex items-center gap-2">
                        <span className="font-medium text-foreground">Payment Status:</span>
                        <Badge variant="outline" className="font-normal text-emerald-600 dark:text-emerald-400">
                            {paymentCounts.paid || 0} Paid
                        </Badge>
                        <Badge variant="outline" className="font-normal text-amber-600 dark:text-amber-400">
                            {paymentCounts.pending || 0} Unpaid
                        </Badge>
                        {(paymentCounts.failed || 0) > 0 && (
                            <Badge variant="destructive" className="font-normal">
                                {paymentCounts.failed} Failed
                            </Badge>
                        )}
                    </div>
                    <div className="flex items-center gap-1.5">
                        <AlertCircle className="size-3.5 text-muted-foreground" />
                        <span>
                            {(statusCounts.cancelled || 0)} cancelled, {(statusCounts.expired || 0)} expired
                        </span>
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}
