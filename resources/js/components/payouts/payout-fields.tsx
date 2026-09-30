import { useState } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Skeleton } from '@/components/ui/skeleton';

export type PayoutProvider = { code: string; name: string };

export type SavedPayout = {
    method: string | null;
    bank_code: string | null;
    bank_name: string | null;
    account_number: string | null;
    account_name: string | null;
    is_active: boolean;
};

interface PayoutFieldsProps {
    payout: SavedPayout;
    methods: Array<{ value: string; label: string }>;
    /** Undefined while the deferred list from Paystack is loading. */
    providers?: Record<string, PayoutProvider[]>;
    errors: Partial<Record<string, string>>;
}

/**
 * The payout method, network or bank, and account number inputs, for use inside an Inertia
 * `<Form>`. Shared by Settings → Payouts and the onboarding payment step.
 */
export default function PayoutFields({
    payout,
    methods,
    providers,
    errors,
}: PayoutFieldsProps) {
    const [method, setMethod] = useState(payout.method ?? 'mobile_money');
    const options = providers?.[method] ?? [];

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

            <div className="grid gap-2">
                <Label htmlFor="bank_code">
                    {method === 'mobile_money' ? 'Network' : 'Bank'}
                </Label>
                {providers === undefined ? (
                    <Skeleton className="h-9 w-full" />
                ) : options.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Could not load the list from Paystack. Refresh the page
                        to try again.
                    </p>
                ) : (
                    <NativeSelect
                        key={method}
                        id="bank_code"
                        name="bank_code"
                        className="w-full"
                        defaultValue={
                            payout.method === method
                                ? (payout.bank_code ?? '')
                                : ''
                        }
                        required
                    >
                        <NativeSelectOption value="">
                            Choose…
                        </NativeSelectOption>
                        {options.map((provider) => (
                            <NativeSelectOption
                                key={provider.code}
                                value={provider.code}
                            >
                                {provider.name}
                            </NativeSelectOption>
                        ))}
                    </NativeSelect>
                )}
                <InputError message={errors.bank_code} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="account_number">
                    {method === 'mobile_money'
                        ? 'MoMo number'
                        : 'Account number'}
                </Label>
                <Input
                    id="account_number"
                    name="account_number"
                    inputMode="numeric"
                    placeholder={
                        method === 'mobile_money'
                            ? '0241234567'
                            : 'Account number'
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
        </>
    );
}
