import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatMoney } from '@/lib/money';
import { store } from '@/routes/payouts/requests';

export type PayoutBalance = {
    gross: string;
    commission: string;
    requested: string;
    available: string;
    commission_percent: number;
};

export type PayoutRequestItem = {
    id: string;
    amount: string;
    currency: string;
    status: 'pending' | 'paid' | 'rejected';
    status_label: string;
    account: string;
    account_name: string | null;
    reference: string | null;
    note: string | null;
    created_at: string;
    processed_at: string | null;
};

interface Props {
    balance: PayoutBalance;
    requests: PayoutRequestItem[];
    currency: string;
    hasPayoutAccount: boolean;
}

const statusVariant = {
    pending: 'secondary',
    paid: 'default',
    rejected: 'destructive',
} as const;

/**
 * The online balance a business can ask StalloHub to pay out, the request form, and the
 * history of earlier requests.
 */
export default function PayoutRequestPanel({
    balance,
    requests,
    currency,
    hasPayoutAccount,
}: Props) {
    const hasPending = requests.some((request) => request.status === 'pending');
    const canRequest =
        hasPayoutAccount && !hasPending && Number(balance.available) >= 1;

    return (
        <section className="space-y-4">
            <div className="grid gap-3 border p-4 text-sm sm:grid-cols-3">
                <div>
                    <p className="text-muted-foreground">Online sales</p>
                    <p className="font-medium tabular-nums">
                        {formatMoney(balance.gross, currency)}
                    </p>
                </div>
                <div>
                    <p className="text-muted-foreground">
                        Platform fee ({balance.commission_percent}%)
                    </p>
                    <p className="font-medium tabular-nums">
                        {formatMoney(balance.commission, currency)}
                    </p>
                </div>
                <div>
                    <p className="text-muted-foreground">
                        Available to pay out
                    </p>
                    <p className="text-lg font-semibold tabular-nums">
                        {formatMoney(balance.available, currency)}
                    </p>
                </div>
            </div>

            <Form
                {...store.form()}
                options={{ preserveScroll: true }}
                resetOnSuccess
                disableWhileProcessing
                className="flex flex-col gap-2 sm:flex-row sm:items-end"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="grid flex-1 gap-2">
                            <Label htmlFor="payout_amount">
                                Request a payout
                            </Label>
                            <Input
                                id="payout_amount"
                                name="amount"
                                inputMode="decimal"
                                defaultValue={balance.available}
                                disabled={!canRequest}
                                required
                            />
                            <InputError message={errors.amount} />
                        </div>
                        <Button
                            type="submit"
                            disabled={processing || !canRequest}
                        >
                            {processing && <Spinner />}
                            Request payout
                        </Button>
                    </>
                )}
            </Form>

            {!hasPayoutAccount && (
                <p className="text-xs text-muted-foreground">
                    Save your payout details below before requesting a payout.
                </p>
            )}
            {hasPending && (
                <p className="text-xs text-muted-foreground">
                    Your last request is waiting to be paid. You can request
                    again once it is settled.
                </p>
            )}

            {requests.length > 0 && (
                <ul className="divide-y border text-sm">
                    {requests.map((request) => (
                        <li
                            key={request.id}
                            className="flex flex-wrap items-center justify-between gap-2 p-3"
                        >
                            <div className="grid gap-0.5">
                                <p className="font-medium tabular-nums">
                                    {formatMoney(
                                        request.amount,
                                        request.currency,
                                    )}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {new Date(
                                        request.created_at,
                                    ).toLocaleDateString()}{' '}
                                    · to {request.account}
                                </p>
                                {request.reference && (
                                    <p className="text-xs text-muted-foreground">
                                        Reference: {request.reference}
                                    </p>
                                )}
                                {request.note && (
                                    <p className="text-xs text-muted-foreground">
                                        {request.note}
                                    </p>
                                )}
                            </div>
                            <Badge variant={statusVariant[request.status]}>
                                {request.status_label}
                            </Badge>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
