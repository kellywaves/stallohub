import { Link } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useCan } from '@/lib/can';
import { useMoney } from '@/lib/money';
import { show as paymentsShow } from '@/routes/payments';

export type OrderPayment = {
    id: string;
    reference: string;
    status: string;
    status_label: string;
    method: string | null;
    amount: string;
    requires_refund: boolean;
    refund_reason: string | null;
    paid_at: string | null;
    created_at: string | null;
};

/**
 * Online payment attempts for the order. Money that arrived but could not be applied to the order
 * is shown prominently, because the merchant has to refund it.
 */
export default function OrderPayments({
    payments,
}: {
    payments: OrderPayment[];
}) {
    const money = useMoney();
    const can = useCan();

    if (payments.length === 0) {
        return null;
    }

    const refunds = payments.filter((payment) => payment.requires_refund);

    return (
        <Card>
            <CardHeader>
                <CardTitle>Online payments</CardTitle>
                <CardDescription>
                    Checkouts started from the customer's order link.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-3 text-sm">
                {refunds.map((payment) => (
                    <div
                        key={`refund-${payment.id}`}
                        className="flex gap-2 rounded-md border border-destructive/40 bg-destructive/5 p-3"
                    >
                        <CircleAlert className="mt-0.5 size-4 shrink-0 text-destructive" />
                        <p>
                            <span className="font-medium">Refund needed:</span>{' '}
                            {money(payment.amount)} was paid (
                            {payment.reference}) but could not be applied to
                            this order. {payment.refund_reason}
                        </p>
                    </div>
                ))}
                <ul className="divide-y">
                    {payments.map((payment) => (
                        <li
                            key={payment.id}
                            className="flex items-center justify-between gap-3 py-2"
                        >
                            <div className="min-w-0">
                                <p className="truncate font-mono text-xs">
                                    {can('payments:view') ? (
                                        <Link
                                            href={paymentsShow(payment.id)}
                                            className="underline underline-offset-4"
                                        >
                                            {payment.reference}
                                        </Link>
                                    ) : (
                                        payment.reference
                                    )}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {payment.method ?? 'Paystack'} ·{' '}
                                    {payment.created_at &&
                                        new Date(
                                            payment.created_at,
                                        ).toLocaleString()}
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <span className="font-medium">
                                    {money(payment.amount)}
                                </span>
                                <Badge
                                    variant={
                                        payment.status === 'success'
                                            ? 'secondary'
                                            : 'outline'
                                    }
                                >
                                    {payment.status_label}
                                </Badge>
                            </div>
                        </li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}
