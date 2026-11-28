import { Form } from '@inertiajs/react';
import { MessageSquarePlus } from 'lucide-react';
import { useState } from 'react';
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
import { Textarea } from '@/components/ui/textarea';
import { store as storeSmsCredits } from '@/routes/admin/businesses/sms-credits';
import type { BusinessSmsCredits } from './types';

/**
 * Where super-admins see a business's prepaid SMS credits and record credits the business paid
 * for by mobile money. Recording texts the business its new balance.
 */
export default function SmsCreditsCard({
    businessSlug,
    smsCredits,
}: {
    businessSlug: string;
    smsCredits: BusinessSmsCredits;
}) {
    return (
        <Card size="sm">
            <CardHeader>
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="grid gap-1">
                        <CardTitle>SMS credits</CardTitle>
                        <CardDescription>
                            {smsCredits.balance.toLocaleString()} credits left.
                            One credit sends one text to one customer.
                        </CardDescription>
                    </div>
                    <TopUpDialog
                        businessSlug={businessSlug}
                        creditPrice={smsCredits.credit_price}
                    />
                </div>
            </CardHeader>
            <CardContent>
                {smsCredits.transactions.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No credits bought yet.
                    </p>
                ) : (
                    <ul className="divide-y border-y">
                        {smsCredits.transactions.map((transaction) => (
                            <li
                                key={transaction.id}
                                className="flex flex-wrap items-start justify-between gap-x-4 gap-y-1 py-2.5 text-sm"
                            >
                                <div className="min-w-0">
                                    <p className="font-medium">
                                        {transaction.credits > 0 ? '+' : ''}
                                        {transaction.credits.toLocaleString()}{' '}
                                        <span className="font-normal text-muted-foreground">
                                            · {transaction.reason}
                                        </span>
                                    </p>
                                    <p className="text-muted-foreground">
                                        Balance{' '}
                                        {transaction.balance_after.toLocaleString()}
                                        {transaction.amount_paid &&
                                            ` · GHS ${transaction.amount_paid}`}
                                        {transaction.reference &&
                                            ` · ${transaction.reference}`}
                                    </p>
                                    {transaction.note && (
                                        <p className="break-words text-muted-foreground">
                                            {transaction.note}
                                        </p>
                                    )}
                                </div>
                                <p className="text-right text-xs text-muted-foreground">
                                    {transaction.created_at &&
                                        new Date(
                                            transaction.created_at,
                                        ).toLocaleDateString(undefined, {
                                            day: 'numeric',
                                            month: 'short',
                                            year: 'numeric',
                                        })}
                                    {transaction.creator &&
                                        ` · ${transaction.creator}`}
                                </p>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function TopUpDialog({
    businessSlug,
    creditPrice,
}: {
    businessSlug: string;
    creditPrice: string;
}) {
    const [open, setOpen] = useState(false);
    const [credits, setCredits] = useState('');
    const suggestedAmount =
        Number(credits) > 0
            ? (Number(credits) * Number(creditPrice)).toFixed(2)
            : '';

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button size="sm" variant="outline">
                    <MessageSquarePlus className="mr-2 size-4" />
                    Add credits
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Add SMS credits</DialogTitle>
                    <DialogDescription>
                        Record credits the business paid for. Each credit costs
                        GHS {creditPrice}. The business is texted its new
                        balance.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...storeSmsCredits.form(businessSlug)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => {
                        setOpen(false);
                        setCredits('');
                    }}
                    disableWhileProcessing
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="sms_credits">Credits</Label>
                                    <Input
                                        id="sms_credits"
                                        name="credits"
                                        type="number"
                                        min={1}
                                        value={credits}
                                        onChange={(event) =>
                                            setCredits(event.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.credits} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="sms_amount_paid">
                                        Amount paid (GHS)
                                    </Label>
                                    <Input
                                        id="sms_amount_paid"
                                        name="amount_paid"
                                        inputMode="decimal"
                                        placeholder={suggestedAmount || '0.00'}
                                        required
                                    />
                                    <InputError message={errors.amount_paid} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="sms_reference">
                                    Transaction ID{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Input
                                    id="sms_reference"
                                    name="reference"
                                    autoComplete="off"
                                    placeholder="From the payment message"
                                />
                                <InputError message={errors.reference} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="sms_note">
                                    Note{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Textarea id="sms_note" name="note" rows={2} />
                                <InputError message={errors.note} />
                            </div>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Add and text balance
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
