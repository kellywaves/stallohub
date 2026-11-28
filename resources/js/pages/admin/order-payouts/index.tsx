import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatMoney } from '@/lib/money';
import {
    check,
    failed as markNotSent,
    index,
    paid,
    refund,
    refundOutcome,
    release,
} from '@/routes/admin/order-payouts';

type AdminOrderPayout = {
    id: string;
    status: string;
    provider: string;
    currency: string;
    gross: string;
    commission: string;
    fee: string;
    net: string;
    attempts: number;
    failure_reason: string | null;
    resolution: string | null;
    dispute_note: string | null;
    disputed_at: string | null;
    released_at: string | null;
    delivered_at: string | null;
    order: { order_number: number; url: string };
    business: {
        name: string;
        payout_method: string | null;
        payout_provider: string | null;
        payout_account: string | null;
        payout_account_name: string | null;
    };
};

interface Props {
    disputed: AdminOrderPayout[];
    failed: AdminOrderPayout[];
    stuck: AdminOrderPayout[];
    flagged: AdminOrderPayout[];
}

type Action =
    | { kind: 'refund'; payout: AdminOrderPayout }
    | { kind: 'paid'; payout: AdminOrderPayout }
    | { kind: 'refunded'; payout: AdminOrderPayout };

const reasons: Record<string, string> = {
    bank_manual: 'Bank account: pay by hand',
    no_payout_details: 'No payout details yet',
    reversed: 'Transfer reversed by the provider',
    otp: 'Provider wants an OTP: turn it off for transfers',
    unreachable: 'Provider could not be reached',
    not_sent: 'Marked as not sent: retry it',
    paid_twice: 'Paid twice: recover the extra payment from the vendor',
    paid_after_refund:
        'Vendor paid after the customer was refunded: recover it',
};

export default function AdminOrderPayouts({
    disputed,
    failed,
    stuck,
    flagged,
}: Props) {
    const [action, setAction] = useState<Action | null>(null);

    return (
        <>
            <Head title="Vendor payouts" />

            <div className="flex h-full flex-1 flex-col gap-8 overflow-x-auto rounded-xl p-4">
                <Heading
                    title="Vendor payouts"
                    description="Payouts customers reported, payouts that failed or must be paid by hand, and transfers the provider has not confirmed after an hour."
                />

                <Section
                    title="Customer reported a problem"
                    empty="No reported orders."
                    payouts={disputed}
                    render={(payout) => (
                        <>
                            {payout.dispute_note && (
                                <p className="text-sm whitespace-pre-line">
                                    “{payout.dispute_note}”
                                </p>
                            )}
                            <div className="flex flex-wrap gap-2">
                                <ReleaseButton
                                    payout={payout}
                                    label="Pay vendor"
                                />
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    onClick={() =>
                                        setAction({ kind: 'refund', payout })
                                    }
                                >
                                    Refund customer
                                </Button>
                            </div>
                        </>
                    )}
                />

                <Section
                    title="Needs attention"
                    empty="No failed payouts."
                    payouts={failed}
                    render={(payout) => (
                        <>
                            <p className="text-sm text-muted-foreground">
                                {reasons[payout.failure_reason ?? ''] ??
                                    payout.failure_reason}
                            </p>
                            <div className="flex flex-wrap gap-2">
                                {payout.failure_reason !== 'bank_manual' && (
                                    <ReleaseButton
                                        payout={payout}
                                        label="Retry"
                                    />
                                )}
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        setAction({ kind: 'paid', payout })
                                    }
                                >
                                    Mark paid by hand
                                </Button>
                            </div>
                        </>
                    )}
                />

                <Section
                    title="Waiting for the provider"
                    empty="Nothing stuck."
                    payouts={stuck}
                    render={(payout) =>
                        payout.status === 'refunded' ? (
                            <>
                                <p className="text-sm text-muted-foreground">
                                    Paystack never confirmed this refund. Check
                                    the Paystack dashboard, then record what
                                    happened.
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        size="sm"
                                        onClick={() =>
                                            setAction({
                                                kind: 'refunded',
                                                payout,
                                            })
                                        }
                                    >
                                        Refund went through
                                    </Button>
                                    <PostButton
                                        form={refundOutcome.form(payout.id)}
                                        outcome="not_refunded"
                                        label="Refund did not happen"
                                        variant="outline"
                                    />
                                </div>
                            </>
                        ) : (
                            <>
                                <p className="text-sm text-muted-foreground">
                                    Sent{' '}
                                    {payout.released_at &&
                                        new Date(
                                            payout.released_at,
                                        ).toLocaleString()}
                                    , no final answer from {payout.provider}{' '}
                                    yet.
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    <PostButton
                                        form={check.form(payout.id)}
                                        label={`Check with ${payout.provider}`}
                                    />
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            setAction({ kind: 'paid', payout })
                                        }
                                    >
                                        It was paid
                                    </Button>
                                    <PostButton
                                        form={markNotSent.form(payout.id)}
                                        label="It was not sent"
                                        variant="outline"
                                    />
                                </div>
                            </>
                        )
                    }
                />

                <Section
                    title="Flagged"
                    empty="Nothing flagged."
                    payouts={flagged}
                    render={(payout) => (
                        <p className="text-sm text-destructive">
                            {reasons[payout.failure_reason ?? ''] ??
                                payout.failure_reason}
                        </p>
                    )}
                />
            </div>

            <Dialog
                open={action !== null}
                onOpenChange={(open) => !open && setAction(null)}
            >
                {action && (
                    <DialogContent>
                        <Form
                            {...(action.kind === 'refund'
                                ? refund.form(action.payout.id)
                                : action.kind === 'refunded'
                                  ? refundOutcome.form(action.payout.id)
                                  : paid.form(action.payout.id))}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setAction(null)}
                            className="grid gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    {action.kind === 'refunded' && (
                                        <input
                                            type="hidden"
                                            name="outcome"
                                            value="refunded"
                                        />
                                    )}
                                    <DialogHeader>
                                        <DialogTitle>
                                            {action.kind === 'refunded'
                                                ? `Record the refund for order #${action.payout.order.order_number}`
                                                : action.kind === 'refund'
                                                  ? `Refund order #${action.payout.order.order_number}`
                                                  : `Record payout for order #${action.payout.order.order_number}`}
                                        </DialogTitle>
                                        <DialogDescription>
                                            {action.kind === 'refunded'
                                                ? 'Enter the refund reference shown in the Paystack dashboard.'
                                                : action.kind === 'refund'
                                                  ? action.payout.provider ===
                                                    'Paystack'
                                                      ? `Paystack refunds ${formatMoney(action.payout.gross, action.payout.currency)} to the customer. The vendor is not paid.`
                                                      : `Send ${formatMoney(action.payout.gross, action.payout.currency)} back to the customer from the Moolre wallet first, then enter its reference. The vendor is not paid.`
                                                  : `Send ${formatMoney(action.payout.net, action.payout.currency)} to ${action.payout.business.payout_account_name ?? action.payout.business.name} (${action.payout.business.payout_provider ?? ''} ${action.payout.business.payout_account ?? ''}) first, then enter the transfer reference.`}
                                        </DialogDescription>
                                    </DialogHeader>

                                    {(action.kind !== 'refund' ||
                                        action.payout.provider !==
                                            'Paystack') && (
                                        <div className="grid gap-2">
                                            <Label htmlFor="payout-reference">
                                                Reference
                                            </Label>
                                            <Input
                                                id="payout-reference"
                                                name="reference"
                                                required
                                                maxLength={100}
                                            />
                                            <InputError
                                                message={errors.reference}
                                            />
                                        </div>
                                    )}

                                    <DialogFooter>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            onClick={() => setAction(null)}
                                        >
                                            Cancel
                                        </Button>
                                        <Button
                                            variant={
                                                action.kind === 'refund'
                                                    ? 'destructive'
                                                    : 'default'
                                            }
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            {action.kind === 'refund'
                                                ? 'Refund customer'
                                                : action.kind === 'refunded'
                                                  ? 'Record refund'
                                                  : 'Mark paid'}
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    </DialogContent>
                )}
            </Dialog>
        </>
    );
}

function PostButton({
    form,
    outcome,
    label,
    variant = 'default',
}: {
    form: { action: string; method: 'post' };
    outcome?: string;
    label: string;
    variant?: 'default' | 'outline';
}) {
    return (
        <Form {...form} options={{ preserveScroll: true }}>
            {({ processing }) => (
                <>
                    {outcome && (
                        <input type="hidden" name="outcome" value={outcome} />
                    )}
                    <Button size="sm" variant={variant} disabled={processing}>
                        {processing && <Spinner />}
                        {label}
                    </Button>
                </>
            )}
        </Form>
    );
}

function ReleaseButton({
    payout,
    label,
}: {
    payout: AdminOrderPayout;
    label: string;
}) {
    return (
        <Form {...release.form(payout.id)} options={{ preserveScroll: true }}>
            {({ processing }) => (
                <Button size="sm" disabled={processing}>
                    {processing && <Spinner />}
                    {label}
                </Button>
            )}
        </Form>
    );
}

function Section({
    title,
    empty,
    payouts,
    render,
}: {
    title: string;
    empty: string;
    payouts: AdminOrderPayout[];
    render: (payout: AdminOrderPayout) => React.ReactNode;
}) {
    return (
        <section className="grid gap-3">
            <h2 className="flex items-center gap-2 font-semibold">
                {title}
                <Badge variant="secondary">{payouts.length}</Badge>
            </h2>

            {payouts.length === 0 ? (
                <p className="text-sm text-muted-foreground">{empty}</p>
            ) : (
                <ul className="grid gap-3">
                    {payouts.map((payout) => (
                        <li
                            key={payout.id}
                            className="grid gap-3 rounded-xl border p-4"
                        >
                            <div className="flex flex-wrap items-baseline justify-between gap-2">
                                <div>
                                    <a
                                        href={payout.order.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="font-medium underline-offset-4 hover:underline"
                                    >
                                        Order #{payout.order.order_number}
                                    </a>{' '}
                                    <span className="text-muted-foreground">
                                        · {payout.business.name} ·{' '}
                                        {payout.provider}
                                    </span>
                                </div>
                                <span className="font-semibold">
                                    {formatMoney(payout.net, payout.currency)}
                                </span>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Paid{' '}
                                {formatMoney(payout.gross, payout.currency)} ·
                                commission{' '}
                                {formatMoney(
                                    payout.commission,
                                    payout.currency,
                                )}{' '}
                                · fees{' '}
                                {formatMoney(payout.fee, payout.currency)}
                                {payout.attempts > 0 &&
                                    ` · ${payout.attempts} attempt(s)`}
                            </p>
                            {render(payout)}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

AdminOrderPayouts.layout = {
    breadcrumbs: [{ title: 'Vendor payouts', href: index() }],
};
