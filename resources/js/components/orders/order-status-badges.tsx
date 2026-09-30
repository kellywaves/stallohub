import { Badge } from "@/components/ui/badge";

const statusLabels: Record<string, string> = {
    pending: "Awaiting payment",
    confirmed: "Confirmed",
    completed: "Completed",
    cancelled: "Cancelled",
    expired: "Expired",
};

const paymentLabels: Record<string, string> = {
    pending: "Unpaid",
    paid: "Paid",
    failed: "Payment failed",
    refunded: "Refunded",
    partially_refunded: "Partly refunded",
};

const fulfillmentLabels: Record<string, string> = {
    unfulfilled: "Unfulfilled",
    preparing: "Preparing",
    ready: "Ready",
    assigned: "Assigned",
    picked_up: "Picked up",
    out_for_delivery: "Out for delivery",
    delivered: "Delivered",
};

export function OrderStatusBadge({ status }: { status: string }) {
    const variant =
        status === "completed"
            ? "secondary"
            : status === "cancelled" || status === "expired"
              ? "destructive"
              : "outline";

    return <Badge variant={variant}>{statusLabels[status] ?? status}</Badge>;
}

export function PaymentStatusBadge({ status }: { status: string }) {
    const variant =
        status === "paid"
            ? "secondary"
            : status === "failed"
              ? "destructive"
              : "outline";

    return <Badge variant={variant}>{paymentLabels[status] ?? status}</Badge>;
}

export function FulfillmentStatusBadge({ status }: { status: string }) {
    return (
        <Badge variant={status === "delivered" ? "secondary" : "outline"}>
            {fulfillmentLabels[status] ?? status}
        </Badge>
    );
}

export function OrderBadges({
    status,
    paymentStatus,
    fulfillmentStatus,
}: {
    status: string;
    paymentStatus: string;
    fulfillmentStatus: string;
}) {
    return (
        <div className="flex flex-wrap gap-1">
            <OrderStatusBadge status={status} />
            <PaymentStatusBadge status={paymentStatus} />
            <FulfillmentStatusBadge status={fulfillmentStatus} />
        </div>
    );
}
