import { useState } from 'react';
import { toMinor } from '@/components/orders/order-items-editor';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';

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

/**
 * The lowest price, in pesewas, at which the vendor still receives `target` from an online sale:
 * the customer covers the payment fee and the commission. Null when the rates leave nothing over.
 */
export function priceToReceive(
    target: string,
    rates: PayoutRates,
): number | null {
    const targetMinor = toMinor(target);
    const keptShare = 1 - (rates.fee_percent + rates.commission_percent) / 100;

    if (targetMinor <= 0 || keptShare <= 0) {
        return null;
    }

    const netAt = (minor: number) =>
        payoutBreakdown((minor / 100).toFixed(2), rates).net;
    let gross = Math.ceil(
        (targetMinor + toMinor(rates.transfer_fee)) / keptShare,
    );

    // The closed form ignores rounding to the pesewa; nudge to the exact lowest price.
    while (netAt(gross) < targetMinor) {
        gross++;
    }

    while (gross > targetMinor && netAt(gross - 1) >= targetMinor) {
        gross--;
    }

    return gross;
}

/**
 * Shown under the product price. By default the fee and commission come out of the vendor's share;
 * one tap raises the price so the customer covers them and the vendor keeps what they typed.
 */
export default function PayoutBreakdown({
    price,
    rates,
    currency,
    onPriceChange,
    className = 'sm:col-span-3',
}: {
    price: string;
    rates: PayoutRates;
    currency: string;
    onPriceChange: (price: string) => void;
    className?: string;
}) {
    const [receiveTarget, setReceiveTarget] = useState<string | null>(null);

    if (toMinor(price) <= 0) {
        return null;
    }

    const { commission, fee, net } = payoutBreakdown(price, rates);
    const money = (minor: number) =>
        formatMoney((minor / 100).toFixed(2), currency);
    const coveredPrice = receiveTarget
        ? priceToReceive(receiveTarget, rates)
        : null;
    const isCovered = receiveTarget !== null && coveredPrice === toMinor(price);
    const suggestedPrice = priceToReceive(price, rates);

    return (
        <div
            className={cn(
                'grid gap-1 border bg-muted/30 p-3 text-xs',
                className,
            )}
        >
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
            {isCovered ? (
                <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <p className="text-muted-foreground">
                        The customer covers the fee and commission. Cash
                        customers pay this price too.
                    </p>
                    <Button
                        type="button"
                        variant="link"
                        size="sm"
                        className="h-auto p-0 text-xs"
                        onClick={() => {
                            onPriceChange(receiveTarget);
                            setReceiveTarget(null);
                        }}
                    >
                        Undo
                    </Button>
                </div>
            ) : (
                <>
                    <p className="text-muted-foreground">
                        The customer pays your price. Cash on delivery has no
                        payment fee.
                    </p>
                    {suggestedPrice !== null &&
                        suggestedPrice > toMinor(price) && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="mt-1 h-auto justify-self-start py-1.5 text-xs whitespace-normal"
                                onClick={() => {
                                    setReceiveTarget(price);
                                    onPriceChange(
                                        (suggestedPrice / 100).toFixed(2),
                                    );
                                }}
                            >
                                Charge {money(suggestedPrice)} so you receive{' '}
                                {money(toMinor(price))}
                            </Button>
                        )}
                </>
            )}
        </div>
    );
}
