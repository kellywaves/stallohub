import { Head, Link, router } from '@inertiajs/react';
import {
    Ban,
    Check,
    ChevronDown,
    MessageCircle,
    PackageSearch,
    Plus,
    ReceiptText,
    Search,
    SearchX,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import PublicHeader from '@/components/public-header';
import { ShopLogo } from '@/components/shop-branding';
import SiteFooter from '@/components/site-footer';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useIsClient } from '@/hooks/use-is-client';
import { cn } from '@/lib/utils';
import { help } from '@/routes';
import { show as trackShow } from '@/routes/order-tracking';

type HistoryEvent = { description: string; at: string | null };

type FoundOrder = {
    code: string;
    found: true;
    business: { name: string; logo_url: string | null };
    status: string;
    payment_status: string;
    fulfillment_status: string;
    items_count: number;
    placed_at: string | null;
    history: HistoryEvent[];
};

type TrackingResult = { code: string; found: false } | FoundOrder;

interface Props {
    codes: string[];
    maxCodes: number;
    results: TrackingResult[];
}

/**
 * Customers type the codes from their WhatsApp messages; the codes live in the URL so a
 * lookup can be bookmarked and refreshed.
 */
export default function TrackOrders({ codes, maxCodes, results }: Props) {
    const [inputs, setInputs] = useState<string[]>(
        codes.length > 0 ? codes : [''],
    );
    const [processing, setProcessing] = useState(false);

    const update = (index: number, value: string) =>
        setInputs((current) =>
            current.map((code, i) => (i === index ? value : code)),
        );
    const remove = (index: number) =>
        setInputs((current) =>
            current.length === 1 ? [''] : current.filter((_, i) => i !== index),
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const filled = inputs.map((code) => code.trim()).filter(Boolean);

        if (filled.length === 0) {
            return;
        }

        router.get(
            trackShow.url({ query: { codes: filled } }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    };

    const foundCount = results.filter((result) => result.found).length;

    return (
        <>
            <Head title="Track your order" />

            <div className="flex min-h-svh flex-col bg-muted/40">
                <div className="border-b bg-background">
                    <PublicHeader />

                    <section className="mx-auto grid w-full max-w-2xl gap-6 px-4 pt-6 pb-12 text-center sm:pt-10">
                        <div className="grid justify-items-center gap-3">
                            <span className="flex size-12 items-center justify-center bg-primary/10 text-primary">
                                <PackageSearch className="size-6" />
                            </span>
                            <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
                                Track your order
                            </h1>
                            <p className="max-w-md text-muted-foreground">
                                Enter the tracking code the shop sent you, like{' '}
                                <span className="font-mono font-medium whitespace-nowrap text-foreground">
                                    KOFI-AMS-1042
                                </span>
                                .
                            </p>
                        </div>

                        <form
                            onSubmit={submit}
                            className="grid gap-3 text-left"
                        >
                            {inputs.map((code, index) => (
                                <div key={index} className="flex gap-2">
                                    <div className="relative flex-1">
                                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                        <Input
                                            value={code}
                                            onChange={(event) =>
                                                update(
                                                    index,
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Tracking code"
                                            aria-label={`Tracking code ${index + 1}`}
                                            autoCapitalize="characters"
                                            autoComplete="off"
                                            autoFocus={
                                                index === 0 &&
                                                codes.length === 0
                                            }
                                            spellCheck={false}
                                            maxLength={32}
                                            className="h-12 pl-9 font-mono text-base uppercase"
                                        />
                                    </div>
                                    {(inputs.length > 1 || code !== '') && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon"
                                            className="size-12"
                                            onClick={() => remove(index)}
                                            aria-label={`Remove code ${index + 1}`}
                                        >
                                            <X />
                                        </Button>
                                    )}
                                    {index === 0 && inputs.length === 1 && (
                                        <Button
                                            type="submit"
                                            className="hidden h-12 px-8 sm:inline-flex"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            Track
                                        </Button>
                                    )}
                                </div>
                            ))}

                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <Button
                                    type="button"
                                    variant="link"
                                    size="sm"
                                    className="px-0"
                                    disabled={inputs.length >= maxCodes}
                                    onClick={() => setInputs([...inputs, ''])}
                                >
                                    <Plus /> Track another order
                                </Button>
                                <span className="text-xs text-muted-foreground">
                                    Up to {maxCodes} orders at once
                                </span>
                            </div>

                            <Button
                                type="submit"
                                size="lg"
                                className={cn(
                                    'h-12',
                                    inputs.length === 1 && 'sm:hidden',
                                )}
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Track
                            </Button>
                        </form>
                    </section>
                </div>

                <main className="mx-auto grid w-full max-w-2xl flex-1 content-start gap-4 px-4 py-10">
                    {results.length > 0 ? (
                        <section className="grid gap-4" aria-live="polite">
                            <h2 className="text-sm font-medium text-muted-foreground">
                                {results.length === 1
                                    ? foundCount === 1
                                        ? 'Your order'
                                        : 'No match'
                                    : `${foundCount} of ${results.length} orders found`}
                            </h2>
                            {results.map((result) =>
                                result.found ? (
                                    <OrderCard
                                        key={result.code}
                                        order={result}
                                    />
                                ) : (
                                    <NotFoundCard
                                        key={result.code}
                                        code={result.code}
                                    />
                                ),
                            )}
                        </section>
                    ) : (
                        <WhereToFindYourCode />
                    )}

                    <p className="text-center text-sm text-muted-foreground">
                        Something wrong with an order?{' '}
                        <Link
                            href={help()}
                            className="font-medium text-primary underline-offset-4 hover:underline"
                        >
                            Get help
                        </Link>
                    </p>
                </main>

                <SiteFooter />
            </div>
        </>
    );
}

/** The milestones a customer cares about, in order. */
const milestones = [
    { label: 'Placed', reached: () => true },
    {
        label: 'Confirmed',
        reached: (order: FoundOrder) =>
            order.status === 'confirmed' || order.status === 'completed',
    },
    {
        label: 'Preparing',
        reached: (order: FoundOrder) => fulfillmentStep(order) >= 1,
    },
    {
        label: 'On the way',
        reached: (order: FoundOrder) => fulfillmentStep(order) >= 3,
    },
    {
        label: 'Delivered',
        reached: (order: FoundOrder) =>
            fulfillmentStep(order) >= 6 || order.status === 'completed',
    },
] as const;

const fulfillmentOrder = [
    'unfulfilled',
    'preparing',
    'ready',
    'assigned',
    'picked_up',
    'out_for_delivery',
    'delivered',
];

const fulfillmentStep = (order: FoundOrder) =>
    fulfillmentOrder.indexOf(order.fulfillment_status);

const paymentLabels: Record<string, { label: string; className: string }> = {
    paid: {
        label: 'Paid',
        className:
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    },
    pending: {
        label: 'Awaiting payment',
        className:
            'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
    },
    failed: {
        label: 'Payment failed',
        className: 'bg-red-50 text-red-700 dark:bg-red-950 dark:text-red-300',
    },
    refunded: {
        label: 'Refunded',
        className: 'bg-muted text-muted-foreground',
    },
    partially_refunded: {
        label: 'Partly refunded',
        className: 'bg-muted text-muted-foreground',
    },
};

function OrderCard({ order }: { order: FoundOrder }) {
    const isClient = useIsClient();
    const isClosed = order.status === 'cancelled' || order.status === 'expired';
    const current = milestones.reduce(
        (last, milestone, index) => (milestone.reached(order) ? index : last),
        0,
    );
    const payment = paymentLabels[order.payment_status];

    return (
        <article className="border bg-background">
            <header className="flex items-center gap-3 border-b p-4">
                <div className="flex size-11 shrink-0 items-center justify-center overflow-hidden border bg-background">
                    <ShopLogo url={order.business.logo_url} />
                </div>
                <div className="min-w-0 flex-1">
                    <p className="truncate font-semibold">
                        {order.business.name}
                    </p>
                    <p className="truncate font-mono text-xs text-muted-foreground">
                        {order.code}
                    </p>
                </div>
                {payment && (
                    <span
                        className={cn(
                            'shrink-0 px-2 py-1 text-xs font-medium',
                            payment.className,
                        )}
                    >
                        {payment.label}
                    </span>
                )}
            </header>

            <div className="grid gap-5 p-4">
                {isClosed ? (
                    <p className="flex items-center gap-2 bg-red-50 p-3 text-sm font-medium text-red-700 dark:bg-red-950 dark:text-red-300">
                        <Ban className="size-4 shrink-0" />
                        {order.status === 'cancelled'
                            ? 'This order was cancelled.'
                            : 'This order expired before it was paid.'}
                    </p>
                ) : (
                    <Progress current={current} />
                )}

                {order.history.length > 0 && (
                    <OrderHistory history={order.history} />
                )}

                <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                    <ReceiptText className="size-3.5" />
                    {order.items_count}{' '}
                    {order.items_count === 1 ? 'item' : 'items'}
                    {isClient &&
                        order.placed_at &&
                        ` · placed ${new Date(
                            order.placed_at,
                        ).toLocaleDateString(undefined, {
                            day: 'numeric',
                            month: 'short',
                            year: 'numeric',
                        })}`}
                </p>
            </div>
        </article>
    );
}

/** A horizontal stepper: done steps are ticked, the current one is highlighted. */
function Progress({ current }: { current: number }) {
    return (
        <ol className="grid grid-cols-5" aria-label="Order progress">
            {milestones.map((milestone, index) => {
                const isDone = index < current;
                const isCurrent = index === current;

                return (
                    <li
                        key={milestone.label}
                        className="relative grid justify-items-center gap-2 text-center"
                        aria-current={isCurrent ? 'step' : undefined}
                    >
                        {index > 0 && (
                            <span
                                aria-hidden
                                className={cn(
                                    'absolute top-3.5 right-1/2 h-0.5 w-full -translate-y-1/2',
                                    index <= current
                                        ? 'bg-primary'
                                        : 'bg-border',
                                )}
                            />
                        )}
                        <span
                            className={cn(
                                'relative z-10 flex size-7 items-center justify-center rounded-full border-2 bg-background text-xs font-medium',
                                isDone &&
                                    'border-primary bg-primary text-primary-foreground',
                                isCurrent &&
                                    'border-primary text-primary ring-4 ring-primary/15',
                                !isDone &&
                                    !isCurrent &&
                                    'text-muted-foreground',
                            )}
                        >
                            {isDone ? (
                                <Check className="size-3.5" />
                            ) : (
                                index + 1
                            )}
                        </span>
                        <span
                            className={cn(
                                'text-[11px] leading-tight sm:text-xs',
                                isCurrent
                                    ? 'font-semibold text-foreground'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {milestone.label}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}

function NotFoundCard({ code }: { code: string }) {
    return (
        <article className="flex items-start gap-3 border border-dashed bg-background p-4">
            <SearchX className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
            <div className="min-w-0">
                <p className="truncate font-mono text-sm font-medium">{code}</p>
                <p className="text-sm text-muted-foreground">
                    No order found with this code. Check it against your message
                    from the shop. Codes look like KOFI-AMS-1042.
                </p>
            </div>
        </article>
    );
}

function WhereToFindYourCode() {
    return (
        <section className="grid gap-3">
            <h2 className="text-sm font-medium text-muted-foreground">
                Where to find your tracking code
            </h2>
            <div className="grid gap-3 sm:grid-cols-2">
                <Tip
                    icon={<MessageCircle className="size-5" />}
                    title="In the shop's message"
                >
                    When the shop sends your order on WhatsApp, the tracking
                    code is at the bottom of the message.
                </Tip>
                <Tip
                    icon={<ReceiptText className="size-5" />}
                    title="On your order page"
                >
                    Open the order link from your SMS. The code is next to your
                    order number, at the top.
                </Tip>
            </div>
        </section>
    );
}

function Tip({
    icon,
    title,
    children,
}: {
    icon: ReactNode;
    title: string;
    children: ReactNode;
}) {
    return (
        <div className="grid content-start gap-2 border bg-background p-4 text-sm">
            <span className="text-primary">{icon}</span>
            <p className="font-medium">{title}</p>
            <p className="text-muted-foreground">{children}</p>
        </div>
    );
}

const formatEventTime = (at: string | null) =>
    at
        ? new Date(at).toLocaleString(undefined, {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
              hour: '2-digit',
              minute: '2-digit',
          })
        : '';

/**
 * The latest update is always shown; the rest of the history opens on request, newest first.
 * Times are formatted in the browser only, in the customer's own time zone, so SSR and
 * hydration agree.
 */
function OrderHistory({ history }: { history: HistoryEvent[] }) {
    const isClient = useIsClient();
    const [expanded, setExpanded] = useState(false);
    const shown = expanded ? history : history.slice(0, 1);

    return (
        <div className="bg-muted/50 p-3">
            <p className="mb-2 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                Latest update
            </p>
            <ol className="grid gap-0">
                {shown.map((event, index) => (
                    <li
                        key={`${event.at}-${index}`}
                        className="relative flex gap-3 pb-3 last:pb-0"
                    >
                        <div className="flex flex-col items-center">
                            <span
                                className={cn(
                                    'mt-1.5 size-2.5 shrink-0 rounded-full',
                                    index === 0
                                        ? 'bg-primary'
                                        : 'bg-muted-foreground/40',
                                )}
                            />
                            {index < shown.length - 1 && (
                                <span className="mt-1 w-px flex-1 bg-border" />
                            )}
                        </div>
                        <div className="min-w-0">
                            <p
                                className={cn(
                                    'text-sm',
                                    index === 0
                                        ? 'font-medium'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {event.description}
                            </p>
                            <time
                                dateTime={event.at ?? undefined}
                                className="text-xs text-muted-foreground tabular-nums"
                            >
                                {isClient && formatEventTime(event.at)}
                            </time>
                        </div>
                    </li>
                ))}
            </ol>

            {history.length > 1 && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="mt-2 -ml-2"
                    aria-expanded={expanded}
                    onClick={() => setExpanded(!expanded)}
                >
                    {expanded
                        ? 'Show less'
                        : `Show all ${history.length} updates`}
                    <ChevronDown
                        className={cn(
                            'transition-transform',
                            expanded && 'rotate-180',
                        )}
                    />
                </Button>
            )}
        </div>
    );
}
