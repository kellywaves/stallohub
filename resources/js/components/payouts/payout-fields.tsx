import { useState } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';

export type SavedPayout = {
    method: string | null;
    /** The network or bank name, for display. */
    provider: string | null;
    network: string | null;
    bank_name: string | null;
    account_number: string | null;
    account_name: string | null;
};

export type Option = { value: string; label: string };

interface PayoutFieldsProps {
    payout: SavedPayout;
    methods: Option[];
    networks: Option[];
    errors: Partial<Record<string, string>>;
}

/**
 * The payout method, network or bank, account number and account name inputs, for use inside an
 * Inertia `<Form>`. Shared by Settings → Payouts and the onboarding payment step.
 */
export default function PayoutFields({
    payout,
    methods,
    networks,
    errors,
}: PayoutFieldsProps) {
    const [method, setMethod] = useState(payout.method ?? 'mobile_money');
    const isMobileMoney = method === 'mobile_money';

    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="payout_method">Receive money by</Label>
                <NativeSelect
                    id="payout_method"
                    name="payout_method"
                    className="w-full"
                    value={method}
                    onChange={(event) => setMethod(event.target.value)}
                >
                    {methods.map((option) => (
                        <NativeSelectOption
                            key={option.value}
                            value={option.value}
                        >
                            {option.label}
                        </NativeSelectOption>
                    ))}
                </NativeSelect>
                <InputError message={errors.payout_method} />
            </div>

            {isMobileMoney ? (
                <div className="grid gap-2">
                    <Label htmlFor="network">Network</Label>
                    <NativeSelect
                        id="network"
                        name="network"
                        className="w-full"
                        defaultValue={payout.network ?? ''}
                        required
                    >
                        <NativeSelectOption value="">
                            Choose…
                        </NativeSelectOption>
                        {networks.map((network) => (
                            <NativeSelectOption
                                key={network.value}
                                value={network.value}
                            >
                                {network.label}
                            </NativeSelectOption>
                        ))}
                    </NativeSelect>
                    <InputError message={errors.network} />
                </div>
            ) : (
                <div className="grid gap-2">
                    <Label htmlFor="bank_name">Bank</Label>
                    <Input
                        id="bank_name"
                        name="bank_name"
                        defaultValue={payout.bank_name ?? ''}
                        placeholder="e.g. GCB Bank"
                        maxLength={100}
                        required
                    />
                    <InputError message={errors.bank_name} />
                </div>
            )}

            <div className="grid gap-2">
                <Label htmlFor="account_number">
                    {isMobileMoney ? 'MoMo number' : 'Account number'}
                </Label>
                <Input
                    id="account_number"
                    name="account_number"
                    inputMode="numeric"
                    placeholder={
                        isMobileMoney ? '0241234567' : 'Account number'
                    }
                    required
                />
                <InputError message={errors.account_number} />
                {payout.account_number && (
                    <p className="text-xs text-muted-foreground">
                        Enter the full number again to change it. Currently{' '}
                        {payout.account_number}.
                    </p>
                )}
            </div>

            <div className="grid gap-2">
                <Label htmlFor="account_name">Account name</Label>
                <Input
                    id="account_name"
                    name="account_name"
                    defaultValue={payout.account_name ?? ''}
                    placeholder="Name the account is registered to"
                    maxLength={100}
                    required
                />
                <InputError message={errors.account_name} />
            </div>
        </>
    );
}
