import { Form, Link } from '@inertiajs/react';
import { CheckCircle2, CircleAlert } from 'lucide-react';
import OnboardingShell from '@/components/onboarding/onboarding-shell';
import type { ApplicationSummary } from '@/components/onboarding/onboarding-shell';
import PayoutFields from '@/components/payouts/payout-fields';
import type { Option, SavedPayout } from '@/components/payouts/payout-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { review } from '@/routes/onboarding';
import { update } from '@/routes/onboarding/payment';

interface Props {
    application: ApplicationSummary;
    payout: SavedPayout;
    methods: Option[];
    networks: Option[];
    paymentRequired: boolean;
}

export default function ApplicationPayment({
    application,
    payout,
    methods,
    networks,
    paymentRequired,
}: Props) {
    return (
        <OnboardingShell
            step="payment"
            title="Payment setup"
            description="Where StalloHub sends your money when you request a payout of your online sales."
            application={application}
        >
            {!paymentRequired ? (
                <div className="grid gap-4">
                    <div className="flex gap-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4 text-sm">
                        <CircleAlert className="mt-0.5 size-4 shrink-0 text-amber-600" />
                        <p>
                            Online payments are switched off right now, so
                            customers pay on delivery and you can skip this
                            step. Add your payout account later in Settings →
                            Payouts.
                        </p>
                    </div>
                    <Button asChild className="justify-self-start">
                        <Link href={review()}>Continue</Link>
                    </Button>
                </div>
            ) : (
                <>
                    {payout.account_number !== null && (
                        <div className="flex gap-3 rounded-lg border p-4 text-sm">
                            <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                            <div className="grid gap-1">
                                <p>
                                    Payouts go to {payout.provider}{' '}
                                    {payout.account_number}
                                    {payout.account_name &&
                                        ` (${payout.account_name})`}
                                    .
                                </p>
                                <Link
                                    href={review()}
                                    className="font-medium text-primary underline-offset-4 hover:underline"
                                >
                                    Keep this and continue
                                </Link>
                            </div>
                        </div>
                    )}

                    <Form
                        {...update.form()}
                        disableWhileProcessing
                        className="grid gap-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <PayoutFields
                                    payout={payout}
                                    methods={methods}
                                    networks={networks}
                                    errors={errors}
                                />
                                <p className="text-xs text-muted-foreground">
                                    Make sure the account name matches the
                                    account exactly. We send your payouts here
                                    by hand when you request them.
                                </p>
                                <Button
                                    type="submit"
                                    className="justify-self-start"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Save & continue
                                </Button>
                            </>
                        )}
                    </Form>
                </>
            )}
        </OnboardingShell>
    );
}
