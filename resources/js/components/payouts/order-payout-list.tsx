import { Badge } from '@/components/ui/badge';
import { formatMoney } from '@/lib/money';

export type OrderPayoutItem = {
    id: string;
    order_number: number;
    status: string;
    status_label: string;
    currency: string;
    gross: string;
    commission: string;
    fee: string;
    net: string;
    release_due_at: string | null;
    paid_at: string | null;
};

const tone: Record<
    string,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    paid: 'default',
    held: 'secondary',
    releasing: 'secondary',
    disputed: 'destructive',
    failed: 'destructive',
    refunded: 'outline',
};

/**
 * The business's share of each online-paid order: held until the customer confirms receipt (or
 * the waiting period after delivery passes), then sent to the payout account.
 */
export default function OrderPayoutList({
    payouts,
}: {
    payouts: OrderPayoutItem[];
}) {
    if (payouts.length === 0) {
        return (
            <p className="border p-4 text-sm text-muted-foreground">
                No online-paid orders yet. When a customer pays online, your
                share shows here and is sent to you once they confirm they
                received the order.
            </p>
        );
    }

    return (
        <ul className="divide-y border">
            {payouts.map((payout) => {
                const money = (amount: string) =>
                    formatMoney(amount, payout.currency);
                const date = payout.paid_at ?? payout.release_due_at;

                return (
                    <li key={payout.id} className="grid gap-1 p-3 text-sm">
                        <div className="flex items-center justify-between gap-2">
                            <span className="font-medium">
                                Order #{payout.order_number}
                            </span>
                            <span className="font-semibold">
                                {money(payout.net)}
                            </span>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                            <span>
                                {money(payout.gross)} − commission{' '}
                                {money(payout.commission)} − payment fee{' '}
                                {money(payout.fee)}
                            </span>
                            <span className="flex items-center gap-2">
                                {date && (
                                    <span>
                                        {payout.paid_at ? 'Paid' : 'Due'}{' '}
                                        {new Date(date).toLocaleDateString()}
                                    </span>
                                )}
                                <Badge
                                    variant={tone[payout.status] ?? 'outline'}
                                >
                                    {payout.status_label}
                                </Badge>
                            </span>
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
