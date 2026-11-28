import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import type { Paginated } from '@/components/payments/types';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { show as showBusiness } from '@/routes/admin/businesses';
import { index, update } from '@/routes/admin/sender-ids';

type SenderIdApplication = {
    id: string;
    sender_id: string;
    purpose: string;
    status: 'pending' | 'approved' | 'rejected' | 'retired';
    status_label: string;
    review_note: string | null;
    business: string;
    business_slug: string;
    requested_by: { name: string; phone: string | null } | null;
    reviewed_by: string | null;
    created_at: string | null;
};

interface Props {
    applications: Paginated<SenderIdApplication>;
    pendingCount: number;
}

type Action = {
    application: SenderIdApplication;
    decision: 'approve' | 'reject';
};

export default function AdminSenderIds({ applications, pendingCount }: Props) {
    const [action, setAction] = useState<Action | null>(null);

    return (
        <>
            <Head title="Sender IDs" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
                <Heading
                    title="Sender IDs"
                    description={`Register each name in Arkesel first, then approve it here. ${pendingCount} waiting.`}
                />

                {applications.data.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No sender ID applications yet.
                    </p>
                ) : (
                    <ul className="divide-y border text-sm">
                        {applications.data.map((application) => (
                            <li
                                key={application.id}
                                className="flex flex-wrap items-start justify-between gap-4 p-4"
                            >
                                <div className="grid gap-1">
                                    <p className="font-medium">
                                        <span className="font-mono">
                                            {application.sender_id}
                                        </span>{' '}
                                        ·{' '}
                                        <Link
                                            href={showBusiness(
                                                application.business_slug,
                                            )}
                                            className="underline underline-offset-4"
                                        >
                                            {application.business}
                                        </Link>
                                    </p>
                                    <p>{application.purpose}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {application.created_at &&
                                            `Asked ${new Date(application.created_at).toLocaleString()}`}
                                        {application.requested_by &&
                                            ` by ${application.requested_by.name}`}
                                        {application.reviewed_by &&
                                            ` · reviewed by ${application.reviewed_by}`}
                                    </p>
                                    {application.review_note && (
                                        <p className="text-xs text-muted-foreground">
                                            {application.review_note}
                                        </p>
                                    )}
                                </div>
                                {application.status === 'pending' ? (
                                    <div className="flex gap-2">
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                setAction({
                                                    application,
                                                    decision: 'approve',
                                                })
                                            }
                                        >
                                            Approve
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                setAction({
                                                    application,
                                                    decision: 'reject',
                                                })
                                            }
                                        >
                                            Reject
                                        </Button>
                                    </div>
                                ) : (
                                    <Badge variant="secondary">
                                        {application.status_label}
                                    </Badge>
                                )}
                            </li>
                        ))}
                    </ul>
                )}

                {applications.last_page > 1 && (
                    <nav className="flex flex-wrap gap-1">
                        {applications.links.map((link) =>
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
                                {action.decision === 'approve'
                                    ? `Approve ${action.application.sender_id}`
                                    : `Reject ${action.application.sender_id}`}
                            </DialogTitle>
                            <DialogDescription>
                                {action.decision === 'approve'
                                    ? 'Approve only after the sender ID is approved in Arkesel. Texts sent under a name Arkesel has not approved will fail.'
                                    : 'The business is texted your reason and can apply with another name.'}
                            </DialogDescription>
                        </DialogHeader>
                        <Form
                            {...update.form(action.application.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setAction(null)}
                            disableWhileProcessing
                            className="grid gap-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="decision"
                                        value={action.decision}
                                    />
                                    {action.decision === 'reject' && (
                                        <div className="grid gap-2">
                                            <Label htmlFor="note">
                                                Reason (sent to the business)
                                            </Label>
                                            <Textarea
                                                id="note"
                                                name="note"
                                                maxLength={300}
                                                required
                                            />
                                            <InputError message={errors.note} />
                                        </div>
                                    )}
                                    <InputError message={errors.decision} />
                                    <DialogFooter>
                                        <Button
                                            type="submit"
                                            variant={
                                                action.decision === 'approve'
                                                    ? 'default'
                                                    : 'destructive'
                                            }
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            {action.decision === 'approve'
                                                ? 'Approve and text business'
                                                : 'Reject and text business'}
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

AdminSenderIds.layout = {
    breadcrumbs: [{ title: 'Sender IDs', href: index() }],
};
