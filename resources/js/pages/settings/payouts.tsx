import { Form, Head } from "@inertiajs/react";
import { CheckCircle2, CircleAlert } from "lucide-react";
import { useState } from "react";
import Heading from "@/components/heading";
import InputError from "@/components/input-error";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    NativeSelect,
    NativeSelectOption,
} from "@/components/ui/native-select";
import { Skeleton } from "@/components/ui/skeleton";
import { Spinner } from "@/components/ui/spinner";
import { edit, update } from "@/routes/payouts";

type Provider = { code: string; name: string };

interface Props {
    payout: {
        method: string | null;
        bank_code: string | null;
        bank_name: string | null;
        account_number: string | null;
        account_name: string | null;
        is_active: boolean;
    };
    methods: Array<{ value: string; label: string }>;
    providers?: Record<string, Provider[]>;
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
    const [method, setMethod] = useState(payout.method ?? "mobile_money");
    const options = providers?.[method] ?? [];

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
                                Paid out to {payout.bank_name}{" "}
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
                                ? "Add where you want to be paid. Until then, customers can only pay you as agreed in your chat."
                                : "Online payments are not set up on this platform yet."}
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
                            <div className="grid gap-2">
                                <Label htmlFor="payout_method">
                                    Receive money by
                                </Label>
                                <NativeSelect
                                    id="payout_method"
                                    name="payout_method"
                                    className="w-full"
                                    value={method}
                                    onChange={(event) =>
                                        setMethod(event.target.value)
                                    }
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
                                    {method === "mobile_money"
                                        ? "Network"
                                        : "Bank"}
                                </Label>
                                {providers === undefined ? (
                                    <Skeleton className="h-9 w-full" />
                                ) : options.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Could not load the list from Paystack.
                                        Refresh the page to try again.
                                    </p>
                                ) : (
                                    <NativeSelect
                                        key={method}
                                        id="bank_code"
                                        name="bank_code"
                                        className="w-full"
                                        defaultValue={
                                            payout.method === method
                                                ? (payout.bank_code ?? "")
                                                : ""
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
                                    {method === "mobile_money"
                                        ? "MoMo number"
                                        : "Account number"}
                                </Label>
                                <Input
                                    id="account_number"
                                    name="account_number"
                                    inputMode="numeric"
                                    placeholder={
                                        method === "mobile_money"
                                            ? "0241234567"
                                            : "Account number"
                                    }
                                    required
                                />
                                <InputError message={errors.account_number} />
                                {payout.account_number && (
                                    <p className="text-xs text-muted-foreground">
                                        Enter the full number again to change
                                        it. Currently {payout.account_number}.
                                    </p>
                                )}
                            </div>

                            <p className="text-xs text-muted-foreground">
                                Paystack's fee is deducted from each payment
                                {commissionPercent > 0 &&
                                    `, plus a ${commissionPercent}% platform fee`}
                                . The rest is settled to this account.
                            </p>

                            <Button
                                type="submit"
                                disabled={processing || !paystackConfigured}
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
    breadcrumbs: [{ title: "Payouts", href: edit() }],
};
