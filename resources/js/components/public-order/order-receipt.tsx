import { Form } from '@inertiajs/react';
import { PackageCheck, PackageX } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import type { OrderReceipt as Receipt } from '@/components/public-order/types';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { problem, store } from '@/routes/public-orders/receipt';

/**
 * For online-paid orders: the customer confirms the order arrived, or reports that it did not
 * before the waiting period ends. The shop is paid only after one of these, or once the period passes.
 */
export default function OrderReceipt({
    token,
    receipt,
}: {
    token: string;
    receipt: Receipt;
}) {
    const [reporting, setReporting] = useState(false);

    // The code arrives in the link from the text message; take it out of the address bar so it is
    // not kept in history or shared along with the page.
    useEffect(() => {
        const url = new URL(window.location.href);

        if (url.searchParams.has('receipt')) {
            url.searchParams.delete('receipt');
            window.history.replaceState(window.history.state, '', url);
        }
    }, []);

    if (receipt.state === 'confirmed') {
        return (
            <Notice icon={<PackageCheck className="size-5" />}>
                Thanks for confirming you received your order.
            </Notice>
        );
    }

    if (receipt.state === 'reported') {
        return (
            <Notice icon={<PackageX className="size-5" />}>
                Thanks for telling us. StalloHub will look into it and contact
                you.
            </Notice>
        );
    }

    if (!receipt.can_confirm && !receipt.can_report) {
        return null;
    }

    const until = receipt.report_until
        ? new Date(receipt.report_until).toLocaleDateString(undefined, {
              weekday: 'long',
              day: 'numeric',
              month: 'long',
          })
        : null;

    return (
        <section className="grid gap-3 rounded-xl border bg-background p-4">
            <div>
                <h2 className="font-semibold">
                    {receipt.can_confirm
                        ? 'Did you get your order?'
                        : 'Order not arrived?'}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {receipt.can_confirm
                        ? 'Your payment is held until you confirm.'
                        : 'Your payment is held until you confirm, using the link in the text message we send when the order is delivered.'}
                    {until && ` You can report a problem until ${until}.`}
                </p>
            </div>

            {receipt.can_confirm && !reporting && (
                <Form {...store.form(token)} options={{ preserveScroll: true }}>
                    {({ processing }) => (
                        <>
                            <input
                                type="hidden"
                                name="code"
                                value={receipt.code ?? ''}
                            />
                            <Button className="w-full" disabled={processing}>
                                {processing && <Spinner />}I received my order
                            </Button>
                        </>
                    )}
                </Form>
            )}

            {receipt.can_report && !reporting && (
                <Button
                    variant="outline"
                    className="w-full"
                    onClick={() => setReporting(true)}
                >
                    I didn't receive it
                </Button>
            )}

            {reporting && (
                <Form
                    {...problem.form(token)}
                    options={{ preserveScroll: true }}
                    className="grid gap-3"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="receipt-note">
                                    What happened? (optional)
                                </Label>
                                <Textarea
                                    id="receipt-note"
                                    name="note"
                                    maxLength={500}
                                    rows={3}
                                />
                                <InputError message={errors.note} />
                            </div>
                            <div className="flex gap-2">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => setReporting(false)}
                                >
                                    Back
                                </Button>
                                <Button
                                    variant="destructive"
                                    className="flex-1"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}Report missing
                                    order
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            )}
        </section>
    );
}

function Notice({
    icon,
    children,
}: {
    icon: React.ReactNode;
    children: React.ReactNode;
}) {
    return (
        <section className="flex items-center gap-3 rounded-xl border bg-background p-4 text-sm">
            <span className="text-primary">{icon}</span>
            <p>{children}</p>
        </section>
    );
}
