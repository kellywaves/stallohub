import { Head, Link } from '@inertiajs/react';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import PaymentFilters from '@/components/payments/payment-filters';
import type {
    Option,
    Paginated,
    PaymentEvent,
} from '@/components/payments/types';
import { Badge } from '@/components/ui/badge';
import { index as paymentEventsIndex } from '@/routes/admin/payment-events';
import {
    index as adminPaymentsIndex,
    show as adminPaymentsShow,
} from '@/routes/admin/payments';

type LoggedEvent = PaymentEvent & {
    reference: string | null;
    payment: { id: string; business: string | null } | null;
};

interface Props {
    events: Paginated<LoggedEvent>;
    filters: Record<string, string>;
    eventOptions: Option[];
}

const matchedOptions: Option[] = [
    { value: 'yes', label: 'Matched a payment' },
    { value: 'no', label: 'No matching payment' },
];

export default function PaymentEventsIndex({
    events,
    filters,
    eventOptions,
}: Props) {
    const columns = [
        {
            header: 'Event',
            render: (event: LoggedEvent) => (
                <div className="grid min-w-0 gap-1">
                    <p className="font-medium">{event.label}</p>
                    <p className="truncate font-mono text-xs text-muted-foreground">
                        {event.event}
                        {event.reference && ` · ${event.reference}`}
                    </p>
                    {event.payload && (
                        <details className="text-xs">
                            <summary className="cursor-pointer text-muted-foreground">
                                Payload
                            </summary>
                            <pre className="mt-2 max-h-80 max-w-xl overflow-auto rounded-md bg-muted p-3">
                                {JSON.stringify(event.payload, null, 2)}
                            </pre>
                        </details>
                    )}
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Payment',
            render: (event: LoggedEvent) =>
                event.payment ? (
                    <Link
                        href={adminPaymentsShow(event.payment.id)}
                        className="text-sm underline underline-offset-4"
                    >
                        {event.payment.business ?? 'View payment'}
                    </Link>
                ) : (
                    <Badge variant="destructive">No match</Badge>
                ),
            showOnMobile: true,
            className: 'w-48',
        },
        {
            header: 'Applied',
            render: (event: LoggedEvent) => (
                <Badge variant={event.processed ? 'secondary' : 'outline'}>
                    {event.processed ? 'Applied' : 'Not applied'}
                </Badge>
            ),
            className: 'w-32',
        },
        {
            header: 'Received',
            render: (event: LoggedEvent) => (
                <span className="text-sm text-muted-foreground">
                    {new Date(event.created_at).toLocaleString()}
                </span>
            ),
            className: 'w-44',
        },
    ];

    return (
        <>
            <Head title="Webhook log" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
                <Heading
                    title="Webhook log"
                    description="Every Moolre and Paystack notification and status check, including ones that matched no payment."
                />

                <PaymentFilters
                    url={paymentEventsIndex.url()}
                    filters={filters}
                    withDates={false}
                    selects={[
                        {
                            key: 'event',
                            label: 'Any event',
                            options: eventOptions,
                        },
                        {
                            key: 'matched',
                            label: 'Matched or not',
                            options: matchedOptions,
                        },
                    ]}
                />

                <DataTableWithSearch
                    data={events}
                    columns={columns}
                    searchPlaceholder="Reference..."
                    searchUrl={paymentEventsIndex.url()}
                    itemLabel="events"
                />
            </div>
        </>
    );
}

PaymentEventsIndex.layout = {
    breadcrumbs: [
        { title: 'All payments', href: adminPaymentsIndex() },
        { title: 'Webhook log', href: paymentEventsIndex() },
    ],
};
