import { Form, Link } from '@inertiajs/react';
import { CheckCircle2, CircleAlert } from 'lucide-react';
import OnboardingShell from '@/components/onboarding/onboarding-shell';
import type { ApplicationSummary } from '@/components/onboarding/onboarding-shell';
import PayoutFields from '@/components/payouts/payout-fields';
import type {
    PayoutProvider,
    SavedPayout,
} from '@/components/payouts/payout-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { review } from '@/routes/onboarding';
import { update } from '@/routes/onboarding/payment';

interface Props {
    application: ApplicationSummary;
    payout: SavedPayout;
    methods: Array<{ value: string; label: string }>;
    providers?: Record<string, PayoutProvider[]>;
    paymentRequired: boolean;
}

export default function ApplicationPayment({
    application,
    payout,
    methods,
    providers,
    paymentRequired,
}: Props) {
    return (
        <OnboardingShell
            step="payment"
            title="Payment setup"
            description="Where you receive money when customers pay with mobile money or card. Payments are processed securely by Paystack."
            application={application}
        >
            {!paymentRequired ? (
                <div className="grid gap-4">
                    <div className="flex gap-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4 text-sm">
                        <CircleAlert className="mt-0.5 size-4 shrink-0 text-amber-600" />
                        <p>
                            Online payments are not set up on this platform yet,
                            so you can skip this step. Add your payout account
                            later in Settings → Payouts.
                        </p>
                    </div>
                    <Button asChild className="justify-self-start">
                        <Link href={review()}>Continue</Link>
                    </Button>
                </div>
            ) : (
                <>
                    {payout.is_active && (
                        <div className="flex gap-3 rounded-lg border p-4 text-sm">
                            <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                            <div className="grid gap-1">
                                <p>
                                    Paid out to {payout.bank_name}{' '}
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
                                    providers={providers}
                                    errors={errors}
                                />
                                <p className="text-xs text-muted-foreground">
                                    We check the account name with your bank or
                                    network. Paystack's fee is deducted from
                                    each payment and the rest is settled to this
                                    account.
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
