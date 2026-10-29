import { Form } from '@inertiajs/react';
import {
    CheckCircle2,
    Circle,
    MessageSquareWarning,
    ThumbsUp,
    XCircle,
} from 'lucide-react';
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
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { store as approve } from '@/routes/admin/businesses/approval';
import { store as requestChanges } from '@/routes/admin/businesses/changes-request';
import { store as reject } from '@/routes/admin/businesses/rejection';
import type { RouteFormDefinition } from '@/wayfinder';

export type BusinessApplication = {
    applicant: { name: string; email: string; phone: string | null };
    submitted_at: string | null;
    reviewed_at: string | null;
    reviewer: string | null;
    review_note: string | null;
    can_review: boolean;
    checklist: {
        details: boolean;
        store: boolean;
        payment: boolean;
        payment_required: boolean;
        product_count: number;
        complete: boolean;
    };
    payout: {
        bank_name: string;
        account_number: string | null;
        account_name: string | null;
    } | null;
};

type Decision = 'changes' | 'reject';

/**
 * A self-onboarded business's application, with the super-admin's decision buttons.
 */
export default function ApplicationReviewCard({
    businessSlug,
    storeUrl,
    description,
    application,
}: {
    businessSlug: string;
    storeUrl: string;
    description: string | null;
    application: BusinessApplication;
}) {
    const [decision, setDecision] = useState<Decision | null>(null);
    const { checklist } = application;

    return (
        <Card size="sm">
            <CardHeader>
                <CardTitle>Application</CardTitle>
                <CardDescription>
                    Applied by {application.applicant.name} (
                    {application.applicant.email}
                    {application.applicant.phone &&
                        `, ${application.applicant.phone}`}
                    )
                    {application.submitted_at &&
                        ` · submitted ${new Date(application.submitted_at).toLocaleString()}`}
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4 text-sm">
                {description && (
                    <p className="whitespace-pre-line text-muted-foreground">
                        {description}
                    </p>
                )}

                <ul className="grid gap-2 sm:grid-cols-3">
                    <Check
                        done={checklist.details}
                        label="Details & location"
                    />
                    <Check
                        done={checklist.store}
                        label={`Store · ${checklist.product_count} ${checklist.product_count === 1 ? 'product' : 'products'}`}
                    />
                    <Check
                        done={checklist.payment}
                        label={
                            application.payout
                                ? `Payout · ${application.payout.bank_name} ${application.payout.account_number ?? ''}${application.payout.account_name ? ` (${application.payout.account_name})` : ''}`
                                : checklist.payment_required
                                  ? 'No payout account'
                                  : 'Payout not required'
                        }
                    />
                </ul>

                <p className="text-muted-foreground">
                    Store link (live once approved):{' '}
                    <span className="font-mono">{storeUrl}</span>
                </p>

                {application.review_note && !application.can_review && (
                    <div className="rounded-md border bg-muted/40 p-3">
                        <p className="font-medium">
                            Last review note
                            {application.reviewer &&
                                ` by ${application.reviewer}`}
                        </p>
                        <p className="whitespace-pre-line text-muted-foreground">
                            {application.review_note}
                        </p>
                    </div>
                )}

                {application.can_review && (
                    <div className="flex flex-wrap gap-2">
                        <Form {...approve.form(businessSlug)}>
                            {({ processing }) => (
                                <Button type="submit" disabled={processing}>
                                    {processing ? (
                                        <Spinner />
                                    ) : (
                                        <ThumbsUp className="mr-2 size-4" />
                                    )}
                                    Approve
                                </Button>
                            )}
                        </Form>
                        <Button
                            variant="outline"
                            onClick={() => setDecision('changes')}
                        >
                            <MessageSquareWarning className="mr-2 size-4" />
                            Request changes
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => setDecision('reject')}
                        >
                            <XCircle className="mr-2 size-4 text-destructive" />
                            Reject
                        </Button>
                    </div>
                )}
            </CardContent>

            <DecisionDialog
                open={decision === 'changes'}
                onClose={() => setDecision(null)}
                action={requestChanges.form(businessSlug)}
                title="Request changes"
                description="The owner gets this note by email and in their dashboard, then edits and resubmits."
                label="What needs to change?"
                submitLabel="Send request"
            />
            <DecisionDialog
                open={decision === 'reject'}
                onClose={() => setDecision(null)}
                action={reject.form(businessSlug)}
                title="Reject application"
                description="This is final. The owner is emailed the reason and can start a new application."
                label="Reason"
                submitLabel="Reject application"
                destructive
            />
        </Card>
    );
}

function Check({ done, label }: { done: boolean; label: string }) {
    return (
        <li className="flex items-start gap-2">
            {done ? (
                <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
            ) : (
                <Circle className="mt-0.5 size-4 shrink-0 text-amber-600" />
            )}
            <span className="break-words">{label}</span>
        </li>
    );
}

function DecisionDialog({
    open,
    onClose,
    action,
    title,
    description,
    label,
    submitLabel,
    destructive = false,
}: {
    open: boolean;
    onClose: () => void;
    action: RouteFormDefinition<'post'>;
    title: string;
    description: string;
    label: string;
    submitLabel: string;
    destructive?: boolean;
}) {
    return (
        <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogContent>
                <Form {...action} onSuccess={onClose} className="grid gap-4">
                    {({ errors, processing }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle>{title}</DialogTitle>
                                <DialogDescription>
                                    {description}
                                </DialogDescription>
                            </DialogHeader>
                            <div className="grid gap-2">
                                <Label htmlFor={`note-${title}`}>{label}</Label>
                                <Textarea
                                    id={`note-${title}`}
                                    name="note"
                                    rows={4}
                                    maxLength={2000}
                                    required
                                />
                                <InputError message={errors.note} />
                            </div>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={onClose}
                                >
                                    Cancel
                                </Button>
                                <Button
                                    type="submit"
                                    variant={
                                        destructive ? 'destructive' : 'default'
                                    }
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    {submitLabel}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
