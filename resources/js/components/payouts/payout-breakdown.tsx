import { toMinor } from '@/components/orders/order-items-editor';
import { formatMoney } from '@/lib/money';

export type PayoutRates = {
    commission_percent: number;
    fee_percent: number;
    transfer_fee: string;
};

/**
 * What the vendor receives from one online sale at this price, matching CalculatePayoutBreakdown:
 * the payment fee rounds up to the pesewa, the commission rounds to the nearest one.
 */
export function payoutBreakdown(price: string, rates: PayoutRates) {
    const gross = toMinor(price);
    const commission = Math.round((gross * rates.commission_percent) / 100);
    const fee =
        Math.ceil(Number(((gross * rates.fee_percent) / 100).toFixed(6))) +
        toMinor(rates.transfer_fee);

    return {
        commission,
        fee,
        net: Math.max(0, gross - commission - fee),
    };
}

/** Shown under the product price: the fee and commission come out of the vendor's share, never the customer's. */
export default function PayoutBreakdown({
    price,
    rates,
    currency,
}: {
    price: string;
    rates: PayoutRates;
    currency: string;
}) {
    if (toMinor(price) <= 0) {
        return null;
    }

    const { commission, fee, net } = payoutBreakdown(price, rates);
    const money = (minor: number) =>
        formatMoney((minor / 100).toFixed(2), currency);

    return (
        <div className="grid gap-1 border bg-muted/30 p-3 text-xs sm:col-span-3">
            <p className="font-medium">When a customer pays online</p>
            <div className="flex justify-between text-muted-foreground">
                <span>Payment fee (online orders only)</span>
                <span>−{money(fee)}</span>
            </div>
            {commission > 0 && (
                <div className="flex justify-between text-muted-foreground">
                    <span>StalloHub commission</span>
                    <span>−{money(commission)}</span>
                </div>
            )}
            <div className="flex justify-between font-semibold">
                <span>You receive</span>
                <span>{money(net)}</span>
            </div>
            <p className="text-muted-foreground">
                The customer pays your price. Raise it if you want them to cover
                the fee. Cash on delivery has no payment fee.
            </p>
        </div>
    );
}
