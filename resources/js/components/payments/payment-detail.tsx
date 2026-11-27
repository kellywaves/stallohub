import { Form, Link } from '@inertiajs/react';
import { CircleAlert, RotateCcw } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import { store as refundStore } from '@/routes/admin/payments/refund';
import type { PaymentDetail as Payment } from './types';

const dateTime = (value: string | null) =>
    value ? new Date(value).toLocaleString() : '—';

interface Props {
    payment: Payment;
    /** Link to the order, when the viewer can open it. */
    orderHref?: string;
    /** Super-admins also see the provider's raw payloads. */
    showRawData?: boolean;
}

/**
 * One payment attempt: what was charged, the refund if one is owed, and every event the provider sent.
 */
export default function PaymentDetail({
    payment,
    orderHref,
    showRawData = false,
}: Props) {
    const money = (amount: string | null) =>
        formatMoney(amount, payment.currency);

    // Phones: the columns are `contents` so the cards can be reordered, with who and what
    // (Details) right after any refund instead of below the timeline. lg: restores the columns.
    return (
        <div className="grid gap-6 lg:grid-cols-3">
            <div className="contents lg:col-span-2 lg:grid lg:content-start lg:gap-6">
                {payment.requires_refund && (
                    <RefundCard payment={payment} money={money} />
                )}

                <Card className="order-3 lg:order-none">
                    <CardHeader>
                        <CardTitle>Charge</CardTitle>
                        <CardDescription>
                            What the provider reported for this payment.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-2 text-sm">
                            <Row label="Amount">{money(payment.amount)}</Row>
                            <Row label="Order total">
                                {money(payment.order_total)}
                            </Row>
                            <Row label="Method">{payment.method}</Row>
                            <Row label="Paid from">{payment.charge.payer}</Row>
                            <Row label="Provider transaction">
                                {payment.charge.transaction_id}
                            </Row>
                            <Row label="Network reference">
                                {payment.charge.network_reference}
                            </Row>
                            <Row label="Paid">{dateTime(payment.paid_at)}</Row>
                        </dl>
                    </CardContent>
                </Card>

                <Card className="order-4 lg:order-none">
                    <CardHeader>
                        <CardTitle>Timeline</CardTitle>
                        <CardDescription>
                            Every notification and check recorded for this
                            payment, oldest first.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {payment.timeline.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Nothing from the provider yet. The customer may
                                not have finished checkout.
                            </p>
                        ) : (
                            <ol className="grid gap-4 border-l pl-4">
                                {payment.timeline.map((event) => (
                                    <li key={event.id} className="grid gap-1">
                                        <p className="text-sm font-medium">
                                            {event.label}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {dateTime(event.created_at)}
                                            {event.status &&
                                                ` · ${event.status}`}
                                            {event.gateway_response &&
                                                ` · ${event.gateway_response}`}
                                            {!event.processed &&
                                                ' · not applied'}
                                        </p>
                                        {showRawData && event.payload && (
                                            <RawJson value={event.payload} />
                                        )}
                                    </li>
                                ))}
                            </ol>
                        )}
                    </CardContent>
                </Card>
            </div>

            <div className="contents lg:grid lg:content-start lg:gap-6">
                <Card className="order-2 lg:order-none">
                    <CardHeader>
                        <CardTitle>Details</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-2 text-sm">
                            <Row label="Order">
                                {payment.order &&
                                    (orderHref ? (
                                        <Link
                                            href={orderHref}
                                            className="underline underline-offset-4"
                                        >
                                            #{payment.order.order_number}
                                        </Link>
                                    ) : (
                                        `#${payment.order.order_number}`
                                    ))}
                            </Row>
                            <Row label="Customer">
                                {payment.order?.customer &&
                                    `${payment.order.customer.name} · ${payment.order.customer.phone}`}
                            </Row>
                            <Row label="Reference">
                                <span className="font-mono text-xs break-all">
                                    {payment.reference}
                                </span>
                            </Row>
                            <Row label="Provider ID">
                                {payment.provider_transaction_id}
                            </Row>
                            <Row label="Started">
                                {dateTime(payment.created_at)}
                            </Row>
                        </dl>
                    </CardContent>
                </Card>

                {showRawData && payment.metadata && (
                    <Card className="order-5 lg:order-none">
                        <CardHeader>
                            <CardTitle>Metadata</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <RawJson value={payment.metadata} />
                        </CardContent>
                    </Card>
                )}
            </div>
        </div>
    );
}

function RefundCard({
    payment,
    money,
}: {
    payment: Payment;
    money: (amount: string | null) => string;
}) {
    const [open, setOpen] = useState(false);
    const { refund } = payment;

    return (
        <Card
            className={cn(
                'order-1 lg:order-none',
                payment.refund_outstanding && 'border-destructive/40',
            )}
        >
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    {payment.refund_outstanding && (
                        <CircleAlert className="size-4 text-destructive" />
                    )}
                    {payment.refund_status_label ?? 'Refund needed'}
                </CardTitle>
                <CardDescription>
                    {money(payment.refund_amount)} was paid but could not be
                    applied to the order. {refund.reason}
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4 text-sm">
                {refund.refunded_at ? (
                    <dl className="grid gap-2">
                        <Row label="Refunded">
                            {dateTime(refund.refunded_at)}
                        </Row>
                        <Row label="Reference">{refund.reference}</Row>
                        <Row label="Recorded by">{refund.requested_by}</Row>
                    </dl>
                ) : (
                    !refund.can_refund && (
                        <p className="text-muted-foreground">
                            StalloHub will send this money back to the customer
                            and record it here. It is not part of your payout
                            balance.
                        </p>
                    )
                )}

                {refund.can_refund && (
                    <Dialog open={open} onOpenChange={setOpen}>
                        <DialogTrigger asChild>
                            <Button className="w-full sm:w-auto sm:justify-self-start">
                                <RotateCcw className="mr-2 size-4" />
                                Record refund of {money(payment.refund_amount)}
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Record a refund</DialogTitle>
                                <DialogDescription>
                                    Send {money(payment.refund_amount)} back to{' '}
                                    {payment.order?.customer?.name ??
                                        'the customer'}{' '}
                                    from the provider account first, then enter
                                    the transfer reference. This can't be
                                    undone.
                                </DialogDescription>
                            </DialogHeader>
                            <Form
                                {...refundStore.form(payment.id)}
                                options={{ preserveScroll: true }}
                                onSuccess={() => setOpen(false)}
                                disableWhileProcessing
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="refund_reference">
                                                Transfer reference
                                            </Label>
                                            <Input
                                                id="refund_reference"
                                                name="reference"
                                                maxLength={100}
                                                required
                                            />
                                            <InputError
                                                message={errors.reference}
                                            />
                                        </div>
                                        <InputError message={errors.refund} />
                                        <DialogFooter className="mt-4">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={() => setOpen(false)}
                                            >
                                                Cancel
                                            </Button>
                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                disabled={processing}
                                            >
                                                {processing && <Spinner />}
                                                Record refund
                                            </Button>
                                        </DialogFooter>
                                    </>
                                )}
                            </Form>
                        </DialogContent>
                    </Dialog>
                )}
            </CardContent>
        </Card>
    );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid grid-cols-3 gap-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="col-span-2 break-words">{children || '—'}</dd>
        </div>
    );
}

function RawJson({ value }: { value: unknown }) {
    return (
        <details className="text-xs">
            <summary className="cursor-pointer text-muted-foreground">
                Raw data
            </summary>
            <pre className="mt-2 max-h-80 overflow-auto rounded-md bg-muted p-3">
                {JSON.stringify(value, null, 2)}
            </pre>
        </details>
    );
}
