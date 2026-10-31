import { Form, Link } from '@inertiajs/react';
import { CheckCircle2, Circle, Clock } from 'lucide-react';
import type { ReactNode } from 'react';
import OnboardingShell from '@/components/onboarding/onboarding-shell';
import type { ApplicationSummary } from '@/components/onboarding/onboarding-shell';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useSubscriptionTerms } from '@/lib/support';
import { dashboard, terms } from '@/routes';
import { submit } from '@/routes/onboarding';
import { edit as detailsEdit } from '@/routes/onboarding/details';
import { edit as paymentEdit } from '@/routes/onboarding/payment';
import { edit as storefrontEdit } from '@/routes/onboarding/storefront';
import type { RouteDefinition } from '@/wayfinder';

interface Props {
    application: ApplicationSummary & {
        submitted_at: string | null;
        is_editable: boolean;
    };
    business: {
        name: string;
        type: string | null;
        email: string;
        phone: string | null;
        address: string | null;
        city: string | null;
        currency: string | null;
        description: string | null;
        slug: string;
        store_url: string;
        logo_url: string | null;
        cover_url: string | null;
        payout: {
            bank_name: string;
            account_number: string | null;
            account_name: string | null;
        } | null;
    };
    checklist: {
        details: boolean;
        store: boolean;
        payment: boolean;
        payment_required: boolean;
        product_count: number;
        complete: boolean;
    };
}

export default function ApplicationReview({
    application,
    business,
    checklist,
}: Props) {
    const fee = useSubscriptionTerms();

    if (!application.is_editable) {
        return (
            <OnboardingShell
                step="review"
                title="Application submitted"
                description="Thanks! Our team is reviewing your business."
                application={application}
            >
                <div className="flex gap-3 rounded-lg border border-sky-500/40 bg-sky-500/5 p-4 text-sm">
                    <Clock className="mt-0.5 size-4 shrink-0 text-sky-600" />
                    <div>
                        <p className="font-medium">
                            {business.name} is under review
                        </p>
                        <p className="text-muted-foreground">
                            We'll email you as soon as it's approved; your store
                            at {business.store_url} opens then. Meanwhile you
                            can add more products from your dashboard.
                        </p>
                    </div>
                </div>
                <Button asChild className="justify-self-start">
                    <Link href={dashboard()}>Go to dashboard</Link>
                </Button>
            </OnboardingShell>
        );
    }

    return (
        <OnboardingShell
            step="review"
            title="Review & submit"
            description="Check your details, then send your business to our team for approval."
            application={application}
        >
            {business.cover_url && (
                <img
                    src={business.cover_url}
                    alt=""
                    className="aspect-[3/1] w-full rounded-lg border object-cover"
                />
            )}

            <div className="grid gap-3">
                <ChecklistRow
                    done={checklist.details}
                    title="Business details"
                    edit={detailsEdit}
                >
                    {[
                        business.name,
                        business.type,
                        business.email,
                        business.phone,
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                    <br />
                    {[business.address, business.city]
                        .filter(Boolean)
                        .join(', ') || 'No address yet'}
                </ChecklistRow>

                <ChecklistRow
                    done={checklist.store}
                    title="Store setup"
                    edit={storefrontEdit}
                >
                    {business.store_url}
                    <br />
                    {checklist.product_count}{' '}
                    {checklist.product_count === 1 ? 'product' : 'products'}
                    {!business.description && ' · add a description'}
                </ChecklistRow>

                <ChecklistRow
                    done={checklist.payment}
                    title="Payment setup"
                    edit={paymentEdit}
                >
                    {business.payout
                        ? `${business.payout.bank_name} ${business.payout.account_number ?? ''}${business.payout.account_name ? ` (${business.payout.account_name})` : ''}`
                        : checklist.payment_required
                          ? 'Add where you want to be paid'
                          : 'Not required on this platform yet'}
                </ChecklistRow>
            </div>

            <Form
                {...submit.form()}
                disableWhileProcessing
                className="grid gap-2"
            >
                {({ processing }) => (
                    <>
                        <Button
                            type="submit"
                            size="lg"
                            className="justify-self-start"
                            disabled={processing || !checklist.complete}
                        >
                            {processing && <Spinner />}
                            {application.status === 'changes_requested'
                                ? 'Resubmit for review'
                                : 'Submit for review'}
                        </Button>
                        {!checklist.complete && (
                            <p className="text-xs text-muted-foreground">
                                Finish the steps marked above to submit.
                            </p>
                        )}
                        <p className="text-xs text-muted-foreground">
                            Once your store is live, StalloHub costs{' '}
                            {fee.currency} {fee.fee} a month, paid within{' '}
                            {fee.grace_days} days by mobile money to{' '}
                            {fee.pay_to_number} ({fee.pay_to_name}) with your
                            shop name as the reference. By submitting, you agree
                            to our{' '}
                            <Link
                                href={terms()}
                                className="underline underline-offset-2"
                            >
                                terms of service
                            </Link>
                            .
                        </p>
                    </>
                )}
            </Form>
        </OnboardingShell>
    );
}

function ChecklistRow({
    done,
    title,
    edit,
    children,
}: {
    done: boolean;
    title: string;
    edit: () => RouteDefinition<'get'>;
    children: ReactNode;
}) {
    return (
        <div className="flex items-start gap-3 rounded-lg border p-4 text-sm">
            {done ? (
                <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
            ) : (
                <Circle className="mt-0.5 size-4 shrink-0 text-amber-600" />
            )}
            <div className="min-w-0 flex-1">
                <p className="font-medium">{title}</p>
                <p className="break-words text-muted-foreground">{children}</p>
            </div>
            <Link
                href={edit()}
                className="text-sm font-medium text-primary underline-offset-4 hover:underline"
            >
                Edit
            </Link>
        </div>
    );
}
