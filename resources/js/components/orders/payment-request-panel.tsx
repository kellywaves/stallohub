import { Form, usePoll } from '@inertiajs/react';
import { Smartphone } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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
import { useMoney } from '@/lib/money';
import { store as storePaymentRequest } from '@/routes/orders/payment-request';

type Network = { value: string; label: string; prefixes: string[] };

export type PaymentRequestProps = {
    phone: string | null;
    network: string | null;
    networks: Network[];
    approval_window_seconds: number;
    test_mode: boolean;
    waiting: {
        phone: string | null;
        network: string | null;
        sent_at: string | null;
        display_text: string | null;
    } | null;
};

/** "+233241234567" → "024 123 4567"; anything else is shown as typed. */
function localPhone(phone: string | null): string {
    const match = phone?.match(/^\+233(\d{2})(\d{3})(\d{4})$/);

    return match ? `0${match[1]} ${match[2]} ${match[3]}` : (phone ?? '');
}

function guessNetwork(phone: string, networks: Network[]): string | null {
    const digits = phone.replace(/\D+/g, '');
    const local = digits.startsWith('233')
        ? `0${digits.slice(3)}`
        : digits.startsWith('0')
          ? digits
          : `0${digits}`;

    return (
        networks.find((network) => network.prefixes.includes(local.slice(0, 3)))
            ?.value ?? null
    );
}

/**
 * Lets staff send a mobile money approval prompt to the customer's phone, and shows it waiting
 * until Paystack confirms the payment. The order link keeps working alongside it.
 */
export default function PaymentRequestPanel({
    orderId,
    total,
    canRequest,
    request,
}: {
    orderId: string;
    total: string;
    canRequest: boolean;
    request: PaymentRequestProps;
}) {
    if (request.waiting) {
        return (
            <WaitingForApproval
                waiting={request.waiting}
                windowSeconds={request.approval_window_seconds}
            />
        );
    }

    if (!canRequest) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 border bg-muted/40 p-3 text-sm">
            <p>
                Customer ready to pay? Send a mobile money prompt to their
                phone. They only need to enter their PIN.
            </p>
            <RequestPaymentDialog
                orderId={orderId}
                total={total}
                request={request}
            />
        </div>
    );
}

function RequestPaymentDialog({
    orderId,
    total,
    request,
}: {
    orderId: string;
    total: string;
    request: PaymentRequestProps;
}) {
    const money = useMoney();
    const [open, setOpen] = useState(false);
    const [phone, setPhone] = useState('');
    const [network, setNetwork] = useState('');
    const [networkPicked, setNetworkPicked] = useState(false);

    const changeOpen = (isOpen: boolean) => {
        if (isOpen) {
            setPhone(localPhone(request.phone));
            setNetwork(request.network ?? '');
            setNetworkPicked(false);
        }

        setOpen(isOpen);
    };

    const changePhone = (value: string) => {
        setPhone(value);

        if (!networkPicked) {
            setNetwork(guessNetwork(value, request.networks) ?? '');
        }
    };

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogTrigger asChild>
                <Button>
                    <Smartphone className="mr-2 size-4" />
                    Request payment
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Request {money(total)}</DialogTitle>
                    <DialogDescription>
                        The customer gets a prompt on this phone and approves it
                        with their mobile money PIN. Check the number and
                        network first.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...storePaymentRequest.form(orderId)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    disableWhileProcessing
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="payment-request-phone">
                                    Mobile money number
                                </Label>
                                <Input
                                    id="payment-request-phone"
                                    name="phone"
                                    type="tel"
                                    inputMode="tel"
                                    autoComplete="off"
                                    placeholder="024 123 4567"
                                    value={phone}
                                    onChange={(event) =>
                                        changePhone(event.target.value)
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    Used for this payment only. The customer's
                                    saved number doesn't change.
                                </p>
                                {request.test_mode && (
                                    <p className="text-xs text-amber-700 dark:text-amber-400">
                                        Paystack test mode: only{' '}
                                        <button
                                            type="button"
                                            className="font-medium underline underline-offset-2"
                                            onClick={() => {
                                                setPhone('055 123 4987');
                                                setNetwork('mtn');
                                                setNetworkPicked(true);
                                            }}
                                        >
                                            055 123 4987
                                        </button>{' '}
                                        (MTN) works, and it is approved at once
                                        without a prompt.
                                    </p>
                                )}
                                <InputError message={errors.phone} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="payment-request-network">
                                    Network
                                </Label>
                                <Select
                                    name="network"
                                    value={network}
                                    onValueChange={(value) => {
                                        setNetwork(value);
                                        setNetworkPicked(true);
                                    }}
                                >
                                    <SelectTrigger
                                        id="payment-request-network"
                                        className="w-full"
                                        aria-invalid={Boolean(errors.network)}
                                    >
                                        <SelectValue placeholder="Choose a network" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {request.networks.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.network} />
                            </div>
                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Send prompt
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Polls the order while the customer has the prompt, so the page turns to paid (or lets staff
 * send again) without a manual refresh.
 */
function WaitingForApproval({
    waiting,
    windowSeconds,
}: {
    waiting: NonNullable<PaymentRequestProps['waiting']>;
    windowSeconds: number;
}) {
    usePoll(4000, {
        only: ['order', 'payments', 'paymentRequest', 'actions'],
    });

    const [now, setNow] = useState(() => Date.now());
    const deadline = waiting.sent_at
        ? new Date(waiting.sent_at).getTime() + windowSeconds * 1000
        : now;

    useEffect(() => {
        const timer = window.setInterval(() => setNow(Date.now()), 1000);

        return () => window.clearInterval(timer);
    }, []);

    const secondsLeft = Math.max(0, Math.round((deadline - now) / 1000));

    return (
        <div className="flex flex-wrap items-center gap-3 border bg-muted/40 p-3 text-sm">
            <Spinner />
            <p>
                Waiting for the customer to approve on{' '}
                <span className="font-medium">{localPhone(waiting.phone)}</span>
                {waiting.network && ` (${waiting.network})`}.{' '}
                <span className="text-muted-foreground tabular-nums">
                    {secondsLeft > 0
                        ? `${Math.floor(secondsLeft / 60)}:${String(secondsLeft % 60).padStart(2, '0')} left`
                        : 'Checking with Paystack…'}
                </span>
            </p>
            {waiting.display_text && (
                <p className="w-full text-muted-foreground">
                    Paystack: “{waiting.display_text}”
                </p>
            )}
        </div>
    );
}
