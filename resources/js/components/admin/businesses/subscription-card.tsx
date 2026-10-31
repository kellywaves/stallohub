import { Form } from '@inertiajs/react';
import { Banknote, Receipt } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { store as storeSubscriptionPayment } from '@/routes/admin/businesses/subscription-payments';
import type { BusinessSubscription } from './types';

/** "2026-11-30" → "30 Nov 2026", read as a calendar date so no time zone shifts it a day. */
function formatDate(date: string | null): string {
    if (!date) {
        return '—';
    }

    return new Date(`${date}T00:00:00`).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

function todayInputValue(): string {
    const now = new Date();
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}

/**
 * Where super-admins see whether a live business is paid up and record the monthly fee an agent
 * collected. Recording texts the business a receipt and brings a paused store back.
 */
export default function SubscriptionCard({
    businessSlug,
    subscription,
}: {
    businessSlug: string;
    subscription: BusinessSubscription;
}) {
    return (
        <Card size="sm">
            <CardHeader>
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="grid gap-1">
                        <CardTitle>Monthly subscription</CardTitle>
                        <CardDescription>
                            <SubscriptionState subscription={subscription} />
                        </CardDescription>
                    </div>
                    <RecordPaymentDialog
                        businessSlug={businessSlug}
                        subscription={subscription}
                    />
                </div>
            </CardHeader>
            <CardContent>
                {subscription.payments.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No payments recorded yet.
                    </p>
                ) : (
                    <ul className="divide-y border-y">
                        {subscription.payments.map((payment) => (
                            <li
                                key={payment.id}
                                className="flex flex-wrap items-start justify-between gap-x-4 gap-y-1 py-2.5 text-sm"
                            >
                                <div className="flex min-w-0 items-start gap-3">
                                    <Receipt className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {payment.currency} {payment.amount}{' '}
                                            <span className="font-normal text-muted-foreground">
                                                ·{' '}
                                                {payment.months === 1
                                                    ? '1 month'
                                                    : `${payment.months} months`}
                                            </span>
                                        </p>
                                        <p className="text-muted-foreground">
                                            {payment.covers_from
                                                ? `${formatDate(payment.covers_from)} – ${formatDate(payment.covers_until)}`
                                                : 'Starts when the store goes live'}{' '}
                                            · {payment.method}
                                            {payment.reference &&
                                                ` · ${payment.reference}`}
                                        </p>
                                        {payment.note && (
                                            <p className="break-words text-muted-foreground">
                                                {payment.note}
                                            </p>
                                        )}
                                    </div>
                                </div>
                                <div className="text-right text-xs text-muted-foreground">
                                    <p className="font-mono">
                                        #{payment.receipt_number}
                                    </p>
                                    <p>
                                        Paid {formatDate(payment.paid_on)}
                                        {payment.recorder &&
                                            ` · ${payment.recorder}`}
                                    </p>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function SubscriptionState({
    subscription,
}: {
    subscription: BusinessSubscription;
}) {
    if (!subscription.paid_until) {
        return (
            <>
                Not live yet. A fee paid now starts counting the day the store
                goes live.
            </>
        );
    }

    if (subscription.is_paused) {
        return (
            <span className="flex flex-wrap items-center gap-2">
                <Badge variant="destructive">Store paused</Badge>
                Fee overdue since {formatDate(subscription.paid_until)}. Record
                a payment to bring the store back.
            </span>
        );
    }

    if (subscription.is_overdue) {
        return (
            <span className="flex flex-wrap items-center gap-2">
                <Badge variant="outline">Overdue</Badge>
                Due {formatDate(subscription.paid_until)}. The store pauses
                after {formatDate(subscription.grace_ends_on)}.
            </span>
        );
    }

    return <>Paid until {formatDate(subscription.paid_until)}.</>;
}

function RecordPaymentDialog({
    businessSlug,
    subscription,
}: {
    businessSlug: string;
    subscription: BusinessSubscription;
}) {
    const [open, setOpen] = useState(false);
    const [method, setMethod] = useState('mobile_money');
    const [today, setToday] = useState(todayInputValue);

    const changeOpen = (isOpen: boolean) => {
        if (isOpen) {
            setMethod('mobile_money');
            setToday(todayInputValue());
        }

        setOpen(isOpen);
    };

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogTrigger asChild>
                <Button size="sm">
                    <Banknote className="mr-2 size-4" />
                    Record payment
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Record subscription payment</DialogTitle>
                    <DialogDescription>
                        {subscription.paid_until
                            ? `The months paid start from ${formatDate(subscription.paid_until)}.`
                            : 'The store isn’t live yet, so the months paid start the day it goes live.'}{' '}
                        The business is texted a receipt from StalloHub straight
                        away.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...storeSubscriptionPayment.form(businessSlug)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    disableWhileProcessing
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid grid-cols-[minmax(0,1fr)_7rem] gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="subscription_amount">
                                        Amount ({subscription.currency})
                                    </Label>
                                    <Input
                                        id="subscription_amount"
                                        name="amount"
                                        inputMode="decimal"
                                        defaultValue={
                                            subscription.monthly_fee ?? ''
                                        }
                                        required
                                    />
                                    <InputError message={errors.amount} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="subscription_months">
                                        Months
                                    </Label>
                                    <Input
                                        id="subscription_months"
                                        name="months"
                                        type="number"
                                        min={1}
                                        max={12}
                                        defaultValue={1}
                                        required
                                    />
                                    <InputError message={errors.months} />
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="subscription_method">
                                        Paid by
                                    </Label>
                                    <Select
                                        name="method"
                                        value={method}
                                        onValueChange={setMethod}
                                    >
                                        <SelectTrigger
                                            id="subscription_method"
                                            className="w-full"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {subscription.methods.map(
                                                (option) => (
                                                    <SelectItem
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {option.label}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.method} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="subscription_paid_on">
                                        Paid on
                                    </Label>
                                    <Input
                                        id="subscription_paid_on"
                                        name="paid_on"
                                        type="date"
                                        max={today}
                                        defaultValue={today}
                                        required
                                    />
                                    <InputError message={errors.paid_on} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="subscription_reference">
                                    Transaction ID
                                    {method === 'cash' && (
                                        <span className="font-normal text-muted-foreground">
                                            {' '}
                                            (optional)
                                        </span>
                                    )}
                                </Label>
                                <Input
                                    id="subscription_reference"
                                    name="reference"
                                    autoComplete="off"
                                    placeholder={
                                        method === 'cash'
                                            ? 'Receipt book number'
                                            : 'From the payment message'
                                    }
                                    required={method !== 'cash'}
                                />
                                <InputError message={errors.reference} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="subscription_note">
                                    Note{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Textarea
                                    id="subscription_note"
                                    name="note"
                                    rows={2}
                                    placeholder="Agent name, anything unusual"
                                />
                                <InputError message={errors.note} />
                            </div>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Record and text receipt
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
