import { Form, Head } from '@inertiajs/react';
import { CheckCircle2, CircleAlert } from 'lucide-react';
import Heading from '@/components/heading';
import PayoutFields from '@/components/payouts/payout-fields';
import OrderPayoutList from '@/components/payouts/order-payout-list';
import type { OrderPayoutItem } from '@/components/payouts/order-payout-list';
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
    orderPayouts: OrderPayoutItem[];
}

export default function PayoutSettings({
    payout,
    methods,
    networks,
    onlinePaymentsEnabled,
    commissionPercent,
    orderPayouts,
}: Props) {
    const hasPayout = payout.account_number !== null;

    return (
        <>
            <Head title="Payouts" />

            <h1 className="sr-only">Payout settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Payouts"
                    description="Your share of each online-paid order, sent to you once the customer confirms they received it"
                />

                <OrderPayoutList payouts={orderPayouts} />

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
                                ? 'Add where you want to be paid. Payouts for online orders can only be sent once this is saved.'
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
                                Online payments are held by StalloHub
                                {commissionPercent > 0 &&
                                    `, which keeps a ${commissionPercent}% commission`}
                                . Once the customer confirms they received the
                                order (or a few days after delivery), we send
                                the rest, less the payment fee, to this account.
                                MoMo accounts are paid automatically; bank
                                accounts by hand.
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
