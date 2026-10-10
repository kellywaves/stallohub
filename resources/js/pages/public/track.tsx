import { Head, router } from '@inertiajs/react';
import {
    ChevronDown,
    PackageSearch,
    Plus,
    SearchX,
    ShoppingBag,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { OrderBadges } from '@/components/orders/order-status-badges';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useIsClient } from '@/hooks/use-is-client';
import { cn } from '@/lib/utils';
import { show as trackShow } from '@/routes/order-tracking';

type HistoryEvent = { description: string; at: string | null };

type TrackingResult =
    | { code: string; found: false }
    | {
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

    return (
        <>
            <Head title="Track your order" />

            <div className="min-h-svh bg-muted/40">
                <div className="mx-auto flex max-w-lg flex-col gap-6 px-4 py-8">
                    <header className="flex items-center gap-3">
                        <div className="flex size-12 shrink-0 items-center justify-center rounded-xl border bg-background">
                            <PackageSearch className="size-5 text-muted-foreground" />
                        </div>
                        <div>
                            <h1 className="font-semibold">Track your order</h1>
                            <p className="text-sm text-muted-foreground">
                                Enter the code from your order message, e.g.
                                KOFI-AMS-1042.
                            </p>
                        </div>
                    </header>

                    <form
                        onSubmit={submit}
                        className="flex flex-col gap-3 rounded-xl border bg-background p-4"
                    >
                        {inputs.map((code, index) => (
                            <div
                                key={index}
                                className="flex items-center gap-2"
                            >
                                <Input
                                    value={code}
                                    onChange={(event) =>
                                        update(index, event.target.value)
                                    }
                                    placeholder="Tracking code"
                                    aria-label={`Tracking code ${index + 1}`}
                                    autoCapitalize="characters"
                                    autoComplete="off"
                                    spellCheck={false}
                                    maxLength={32}
                                    className="font-mono uppercase"
                                />
                                {(inputs.length > 1 || code !== '') && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        onClick={() => remove(index)}
                                        aria-label={`Remove code ${index + 1}`}
                                    >
                                        <X />
                                    </Button>
                                )}
                            </div>
                        ))}

                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                disabled={inputs.length >= maxCodes}
                                onClick={() => setInputs([...inputs, ''])}
                            >
                                <Plus /> Add another
                            </Button>
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Looking up…' : 'Track'}
                            </Button>
                        </div>
                    </form>

                    {results.length > 0 && (
                        <section
                            className="flex flex-col gap-3"
                            aria-live="polite"
                        >
                            {results.map((result) => (
                                <TrackingCard
                                    key={result.code}
                                    result={result}
                                />
                            ))}
                        </section>
                    )}
                </div>
            </div>
        </>
    );
}

function TrackingCard({ result }: { result: TrackingResult }) {
    const isClient = useIsClient();

    if (!result.found) {
        return (
            <article className="flex items-center gap-3 rounded-xl border border-dashed bg-background p-4">
                <SearchX className="size-5 shrink-0 text-muted-foreground" />
                <div className="min-w-0">
                    <p className="truncate font-mono text-sm font-medium">
                        {result.code}
                    </p>
                    <p className="text-sm text-muted-foreground">
                        No order found. Check the code and try again.
                    </p>
                </div>
            </article>
        );
    }

    return (
        <article className="flex flex-col gap-3 rounded-xl border bg-background p-4">
            <div className="flex items-center gap-3">
                <div className="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border">
                    {result.business.logo_url ? (
                        <img
                            src={result.business.logo_url}
                            alt=""
                            className="size-full object-cover"
                        />
                    ) : (
                        <ShoppingBag className="size-4 text-muted-foreground" />
                    )}
                </div>
                <div className="min-w-0">
                    <p className="truncate font-medium">
                        {result.business.name}
                    </p>
                    <p className="truncate font-mono text-xs text-muted-foreground">
                        {result.code}
                    </p>
                </div>
            </div>

            <OrderBadges
                status={result.status}
                paymentStatus={result.payment_status}
                fulfillmentStatus={result.fulfillment_status}
            />

            <p className="text-sm text-muted-foreground">
                {result.items_count}{' '}
                {result.items_count === 1 ? 'item' : 'items'}
                {isClient &&
                    result.placed_at &&
                    ` · placed ${new Date(result.placed_at).toLocaleDateString(
                        undefined,
                        { day: 'numeric', month: 'short', year: 'numeric' },
                    )}`}
            </p>

            {result.history.length > 0 && (
                <OrderHistory history={result.history} />
            )}
        </article>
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
 * The latest step is always shown; the rest of the history opens on request, newest first.
 * Times are formatted in the browser only, in the customer's own time zone, so SSR and
 * hydration agree.
 */
function OrderHistory({ history }: { history: HistoryEvent[] }) {
    const isClient = useIsClient();
    const [expanded, setExpanded] = useState(false);
    const shown = expanded ? history : history.slice(0, 1);

    return (
        <div className="border-t pt-3">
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
                        ? 'Collapse track information'
                        : 'More track information'}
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
