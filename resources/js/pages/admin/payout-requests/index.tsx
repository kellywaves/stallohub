import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import type { Option, Paginated } from '@/components/payments/types';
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
import { Textarea } from '@/components/ui/textarea';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import { index, update } from '@/routes/admin/payout-requests';

/** A payout request from before payouts were sent per order, kept for history. */
type PayoutRequestItem = {
    id: string;
    amount: string;
    currency: string;
    status: 'pending' | 'paid' | 'rejected';
    status_label: string;
    account: string;
    account_name: string | null;
    reference: string | null;
    note: string | null;
    created_at: string;
    processed_at: string | null;
};

type AdminPayoutRequest = PayoutRequestItem & {
    provider_name: string;
    payout_method: string;
    account_number: string;
    business: { id: string; name: string; slug: string };
    requested_by: { name: string; phone: string | null } | null;
};

interface Props {
    payoutRequests: Paginated<AdminPayoutRequest>;
    status: string;
    statuses: Option[];
    pendingCount: number;
}

type Action = { request: AdminPayoutRequest; outcome: 'paid' | 'rejected' };

export default function AdminPayoutRequests({
    payoutRequests,
    status,
    statuses,
    pendingCount,
}: Props) {
    const [action, setAction] = useState<Action | null>(null);

    return (
        <>
            <Head title="Payout requests" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
                <Heading
                    title="Payout requests"
                    description={`Send the money from the Moolre wallet, then record the transfer reference here. ${pendingCount} waiting.`}
                />

                <div className="flex flex-wrap gap-2">
                    {statuses.map((option) => (
                        <Button
                            key={option.value}
                            asChild
                            size="sm"
                            variant={
                                option.value === status ? 'default' : 'outline'
                            }
                        >
                            <Link
                                href={index({
                                    query: { status: option.value },
                                })}
                            >
                                {option.label}
                            </Link>
                        </Button>
                    ))}
                </div>

                {payoutRequests.data.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No payout requests here.
                    </p>
                ) : (
                    <ul className="divide-y border text-sm">
                        {payoutRequests.data.map((request) => (
                            <li
                                key={request.id}
                                className="flex flex-wrap items-start justify-between gap-4 p-4"
                            >
                                <div className="grid gap-1">
                                    <p className="font-medium">
                                        {request.business.name} ·{' '}
                                        <span className="tabular-nums">
                                            {formatMoney(
                                                request.amount,
                                                request.currency,
                                            )}
                                        </span>
                                    </p>
                                    <p>
                                        {request.payout_method}:{' '}
                                        {request.provider_name}{' '}
                                        <span className="font-mono">
                                            {request.account_number}
                                        </span>
                                        {request.account_name &&
                                            ` (${request.account_name})`}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        Requested{' '}
                                        {new Date(
                                            request.created_at,
                                        ).toLocaleString()}
                                        {request.requested_by &&
                                            ` by ${request.requested_by.name}`}
                                    </p>
                                    {request.reference && (
                                        <p className="text-xs text-muted-foreground">
                                            Reference: {request.reference}
                                        </p>
                                    )}
                                    {request.note && (
                                        <p className="text-xs text-muted-foreground">
                                            {request.note}
                                        </p>
                                    )}
                                </div>

                                {request.status === 'pending' ? (
                                    <div className="flex gap-2">
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                setAction({
                                                    request,
                                                    outcome: 'paid',
                                                })
                                            }
                                        >
                                            Mark paid
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                setAction({
                                                    request,
                                                    outcome: 'rejected',
                                                })
                                            }
                                        >
                                            Reject
                                        </Button>
                                    </div>
                                ) : (
                                    <Badge
                                        variant={
                                            request.status === 'paid'
                                                ? 'default'
                                                : 'destructive'
                                        }
                                    >
                                        {request.status_label}
                                    </Badge>
                                )}
                            </li>
                        ))}
                    </ul>
                )}

                {payoutRequests.last_page > 1 && (
                    <nav className="flex flex-wrap gap-1">
                        {payoutRequests.links.map((link) =>
                            link.url ? (
                                <Link
                                    key={link.label}
                                    href={link.url}
                                    className={cn(
                                        'border px-3 py-1 text-sm',
                                        link.active && 'bg-muted font-medium',
                                    )}
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ) : null,
                        )}
                    </nav>
                )}
            </div>

            <Dialog
                open={action !== null}
                onOpenChange={(open) => !open && setAction(null)}
            >
                {action && (
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>
                                {action.outcome === 'paid'
                                    ? 'Mark payout as paid'
                                    : 'Reject payout request'}
                            </DialogTitle>
                            <DialogDescription>
                                {action.request.business.name} ·{' '}
                                {formatMoney(
                                    action.request.amount,
                                    action.request.currency,
                                )}{' '}
                                to {action.request.provider_name}{' '}
                                {action.request.account_number}
                            </DialogDescription>
                        </DialogHeader>
                        <Form
                            {...update.form(action.request.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setAction(null)}
                            disableWhileProcessing
                            className="grid gap-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="status"
                                        value={action.outcome}
                                    />
                                    {action.outcome === 'paid' ? (
                                        <div className="grid gap-2">
                                            <Label htmlFor="reference">
                                                Transfer reference
                                            </Label>
                                            <Input
                                                id="reference"
                                                name="reference"
                                                maxLength={100}
                                                required
                                            />
                                            <InputError
                                                message={errors.reference}
                                            />
                                        </div>
                                    ) : (
                                        <div className="grid gap-2">
                                            <Label htmlFor="note">
                                                Reason (sent to the business)
                                            </Label>
                                            <Textarea
                                                id="note"
                                                name="note"
                                                maxLength={500}
                                                required
                                            />
                                            <InputError message={errors.note} />
                                        </div>
                                    )}
                                    <InputError message={errors.status} />
                                    <DialogFooter>
                                        <Button
                                            type="submit"
                                            variant={
                                                action.outcome === 'paid'
                                                    ? 'default'
                                                    : 'destructive'
                                            }
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            {action.outcome === 'paid'
                                                ? 'Mark paid'
                                                : 'Reject request'}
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

AdminPayoutRequests.layout = {
    breadcrumbs: [{ title: 'Payout requests', href: index() }],
};
