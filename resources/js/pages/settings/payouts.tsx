import { Form, Head } from '@inertiajs/react';
import { CheckCircle2, CircleAlert } from 'lucide-react';
import Heading from '@/components/heading';
import PayoutFields from '@/components/payouts/payout-fields';
import type {
    PayoutProvider,
    SavedPayout,
} from '@/components/payouts/payout-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { settingsMobileBack } from '@/layouts/settings/layout';
import { edit, update } from '@/routes/payouts';

interface Props {
    payout: SavedPayout;
    methods: Array<{ value: string; label: string }>;
    providers?: Record<string, PayoutProvider[]>;
    paystackConfigured: boolean;
    commissionPercent: number;
}

export default function PayoutSettings({
    payout,
    methods,
    providers,
    paystackConfigured,
    commissionPercent,
}: Props) {
    return (
        <>
            <Head title="Payouts" />

            <h1 className="sr-only">Payout settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Payouts"
                    description="Where you receive money when customers pay for orders online"
                />

                {payout.is_active ? (
                    <div className="flex gap-3 rounded-lg border p-4 text-sm">
                        <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                        <div>
                            <p className="font-medium">
                                Online payments are on
                            </p>
                            <p className="text-muted-foreground">
                                Paid out to {payout.bank_name}{' '}
                                {payout.account_number}
                                {payout.account_name &&
                                    ` (${payout.account_name})`}
                                .
                            </p>
                        </div>
                    </div>
                ) : (
                    <div className="flex gap-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4 text-sm">
                        <CircleAlert className="mt-0.5 size-4 shrink-0 text-amber-600" />
                        <p>
                            {paystackConfigured
                                ? 'Add where you want to be paid. Until then, customers can only pay you as agreed in your chat.'
                                : 'Online payments are not set up on this platform yet.'}
                        </p>
                    </div>
                )}

                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    disableWhileProcessing
                    className="space-y-5"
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
                                Paystack's fee is deducted from each payment
                                {commissionPercent > 0 &&
                                    `, plus a ${commissionPercent}% platform fee`}
                                . The rest is settled to this account.
                            </p>

                            <Button
                                type="submit"
                                disabled={processing || !paystackConfigured}
                                className="w-full sm:w-auto"
                            >
                                {processing && <Spinner />}
                                Save payout details
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

PayoutSettings.layout = {
    mobileBack: settingsMobileBack,
    breadcrumbs: [{ title: 'Payouts', href: edit() }],
};
