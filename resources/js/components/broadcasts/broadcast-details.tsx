import { Form, Link } from '@inertiajs/react';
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
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { broadcastStatusVariant } from './broadcast-list';
import type { BroadcastPageProps } from './types';

const FILTERS = [
    { value: null, label: 'Everyone' },
    { value: 'failed', label: 'Failed' },
    { value: 'pending', label: 'Waiting' },
    { value: 'sent', label: 'Sent' },
] as const;

/**
 * One broadcast: what it said, what it cost, and who it reached. Scheduled ones can be cancelled.
 */
export default function BroadcastDetails({
    broadcast,
    stats,
    recipients,
    delivery,
    showUrl,
    cancelForm,
    showCredits,
}: BroadcastPageProps & {
    showUrl: (query: Record<string, string>) => string;
    cancelForm: { action: string; method: 'post' };
    showCredits: boolean;
}) {
    return (
        <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <Card size="sm">
                <CardHeader>
                    <CardTitle>Recipients</CardTitle>
                    <CardDescription>
                        {stats.sent} sent · {stats.failed} failed ·{' '}
                        {stats.pending} waiting
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-3">
                    <div className="flex flex-wrap gap-2">
                        {FILTERS.map((filter) => (
                            <Button
                                key={filter.label}
                                asChild
                                size="sm"
                                variant={
                                    delivery === filter.value
                                        ? 'default'
                                        : 'outline'
                                }
                            >
                                <Link
                                    href={showUrl(
                                        filter.value
                                            ? { delivery: filter.value }
                                            : {},
                                    )}
                                    preserveScroll
                                >
                                    {filter.label}
                                </Link>
                            </Button>
                        ))}
                    </div>

                    {recipients.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {broadcast.status === 'scheduled'
                                ? 'Recipients are chosen when the broadcast starts.'
                                : 'Nobody here.'}
                        </p>
                    ) : (
                        <ul className="divide-y border-y text-sm">
                            {recipients.data.map((recipient) => (
                                <li
                                    key={recipient.id}
                                    className="flex flex-wrap items-start justify-between gap-2 py-2.5"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {recipient.name}{' '}
                                            <span className="font-normal text-muted-foreground">
                                                {recipient.phone}
                                            </span>
                                        </p>
                                        {recipient.error && (
                                            <p className="text-destructive">
                                                {recipient.error}
                                            </p>
                                        )}
                                    </div>
                                    <Badge
                                        variant={
                                            recipient.status === 'failed'
                                                ? 'destructive'
                                                : recipient.status === 'sent'
                                                  ? 'default'
                                                  : 'secondary'
                                        }
                                    >
                                        {recipient.status_label}
                                    </Badge>
                                </li>
                            ))}
                        </ul>
                    )}

                    {recipients.last_page > 1 && (
                        <nav className="flex flex-wrap gap-1">
                            {recipients.links.map((link) =>
                                link.url ? (
                                    <Link
                                        key={link.label}
                                        href={link.url}
                                        className={cn(
                                            'border px-3 py-1 text-sm',
                                            link.active &&
                                                'bg-muted font-medium',
                                        )}
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                ) : null,
                            )}
                        </nav>
                    )}
                </CardContent>
            </Card>

            <Card size="sm">
                <CardHeader>
                    <div className="flex items-center justify-between gap-2">
                        <CardTitle>Message</CardTitle>
                        <Badge
                            variant={broadcastStatusVariant(broadcast.status)}
                        >
                            {broadcast.status_label}
                        </Badge>
                    </div>
                </CardHeader>
                <CardContent className="grid gap-3 text-sm">
                    <p className="break-words whitespace-pre-wrap">
                        {broadcast.body}
                    </p>
                    {broadcast.failure_reason === 'insufficient_credits' && (
                        <p className="text-destructive">
                            Not sent: there were not enough SMS credits when it
                            was due. Nothing was charged.
                        </p>
                    )}
                    <dl className="grid gap-1 text-muted-foreground">
                        <div>
                            {broadcast.status === 'scheduled'
                                ? 'Goes out '
                                : 'Scheduled '}
                            {new Date(broadcast.scheduled_at).toLocaleString()}
                        </div>
                        {broadcast.sender_id && (
                            <div>Sent as {broadcast.sender_id}</div>
                        )}
                        {showCredits && broadcast.credits_charged > 0 && (
                            <div>
                                {broadcast.credits_charged} credits charged
                                {broadcast.credits_refunded > 0 &&
                                    `, ${broadcast.credits_refunded} refunded for failed texts`}
                            </div>
                        )}
                        {broadcast.created_by && (
                            <div>By {broadcast.created_by}</div>
                        )}
                    </dl>
                    {broadcast.can_cancel && (
                        <Form
                            action={cancelForm.action}
                            method={cancelForm.method}
                            options={{ preserveScroll: true }}
                            disableWhileProcessing
                        >
                            {({ errors, processing }) => (
                                <>
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        size="sm"
                                        disabled={processing}
                                    >
                                        {processing && <Spinner />}
                                        Cancel broadcast
                                    </Button>
                                    <InputError message={errors.broadcast} />
                                </>
                            )}
                        </Form>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
