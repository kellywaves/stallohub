import { Form, Head } from '@inertiajs/react';
import { CheckCircle2, CircleAlert } from 'lucide-react';
import Heading from '@/components/heading';
import PayoutFields from '@/components/payouts/payout-fields';
import PayoutRequestPanel from '@/components/payouts/payout-request-panel';
import type {
    PayoutBalance,
    PayoutRequestItem,
} from '@/components/payouts/payout-request-panel';
import type { Option, SavedPayout } from '@/components/payouts/payout-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { settingsMobileBack } from '@/layouts/settings/layout';
import { edit, update } from '@/routes/payouts';

interface Props {
    payout: SavedPayout;
    methods: Option[];
    networks: Option[];
    onlinePaymentsEnabled: boolean;
    commissionPercent: number;
    balance: PayoutBalance;
    payoutRequests: PayoutRequestItem[];
}

export default function PayoutSettings({
    payout,
    methods,
    networks,
    onlinePaymentsEnabled,
    commissionPercent,
    balance,
    payoutRequests,
}: Props) {
    const currency = payoutRequests[0]?.currency ?? 'GHS';
    const hasPayout = payout.account_number !== null;

    return (
        <>
            <Head title="Payouts" />

            <h1 className="sr-only">Payout settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Payouts"
                    description="Where StalloHub sends your money when you request a payout"
                />

                <PayoutRequestPanel
                    balance={balance}
                    requests={payoutRequests}
                    currency={currency}
                    hasPayoutAccount={hasPayout}
                />

                <Heading
                    variant="small"
                    title="Payout account"
                    description="The MoMo wallet or bank account we send your payouts to"
                />

                {hasPayout ? (
                    <div className="flex gap-3 border p-4 text-sm">
                        <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                        <div>
                            <p className="font-medium">Payout account saved</p>
                            <p className="text-muted-foreground">
                                Payouts go to {payout.provider}{' '}
                                {payout.account_number}
                                {payout.account_name &&
                                    ` (${payout.account_name})`}
                                .
                            </p>
                        </div>
                    </div>
                ) : (
                    <div className="flex gap-3 border border-amber-500/40 bg-amber-500/5 p-4 text-sm">
                        <CircleAlert className="mt-0.5 size-4 shrink-0 text-amber-600" />
                        <p>
                            {onlinePaymentsEnabled
                                ? 'Add where you want to be paid. You need this before you can request a payout of your online sales.'
                                : 'Online payments are switched off right now, so customers pay on delivery. You can still save where you want to be paid.'}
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
                                networks={networks}
                                errors={errors}
                            />

                            <p className="text-xs text-muted-foreground">
                                Online payments are collected by StalloHub
                                {commissionPercent > 0 &&
                                    `, which keeps a ${commissionPercent}% platform fee`}
                                . Request a payout and we send the rest to this
                                account.
                            </p>

                            <Button
                                type="submit"
                                disabled={processing}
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
