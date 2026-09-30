import { Form } from '@inertiajs/react';
import { useState } from 'react';
import AddressPicker, { addressFromRecord } from '@/components/address-picker';
import type { AddressValue } from '@/components/address-picker';
import InputError from '@/components/input-error';
import OnboardingShell from '@/components/onboarding/onboarding-shell';
import type { ApplicationSummary } from '@/components/onboarding/onboarding-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { currencyForCountry } from '@/lib/currency';
import { update } from '@/routes/onboarding/details';

interface Props {
    application: ApplicationSummary;
    business: {
        name: string;
        type: string | null;
        email: string;
        phone: string | null;
        address: string | null;
        city: string | null;
        region: string | null;
        country: string | null;
        latitude: number | null;
        longitude: number | null;
        mapbox_id: string | null;
        currency: string | null;
    };
    businessTypes: Array<{ value: string; label: string }>;
}

export default function ApplicationDetails({
    application,
    business,
    businessTypes,
}: Props) {
    const [location, setLocation] = useState(() => addressFromRecord(business));
    const [currency, setCurrency] = useState(business.currency ?? 'GHS');

    const changeLocation = (next: AddressValue) => {
        setLocation(next);
        setCurrency((current) => currencyForCountry(next.country) ?? current);
    };

    return (
        <OnboardingShell
            step="details"
            title="Business details"
            description="How customers and our team can reach you, and where you are based. Your location puts your shop on the map."
            application={application}
        >
            <Form
                {...update.form()}
                disableWhileProcessing
                className="grid gap-5 sm:grid-cols-2"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="grid gap-2 sm:col-span-2">
                            <Label htmlFor="name">Business name</Label>
                            <Input
                                id="name"
                                name="name"
                                defaultValue={business.name}
                                required
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="type">Business type</Label>
                            <NativeSelect
                                id="type"
                                name="type"
                                className="w-full"
                                defaultValue={business.type ?? ''}
                                required
                            >
                                <NativeSelectOption value="">
                                    Select a type
                                </NativeSelectOption>
                                {businessTypes.map((type) => (
                                    <NativeSelectOption
                                        key={type.value}
                                        value={type.value}
                                    >
                                        {type.label}
                                    </NativeSelectOption>
                                ))}
                            </NativeSelect>
                            <InputError message={errors.type} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="currency">Currency</Label>
                            <Input
                                id="currency"
                                name="currency"
                                value={currency}
                                onChange={(event) =>
                                    setCurrency(
                                        event.target.value.toUpperCase(),
                                    )
                                }
                                maxLength={3}
                                required
                            />
                            <InputError message={errors.currency} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="email">Business email</Label>
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                defaultValue={business.email}
                                required
                            />
                            <InputError message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="phone">
                                Business phone (WhatsApp)
                            </Label>
                            <Input
                                id="phone"
                                name="phone"
                                type="tel"
                                defaultValue={business.phone ?? ''}
                                placeholder="024 000 0000"
                                required
                            />
                            <InputError message={errors.phone} />
                        </div>

                        <AddressPicker
                            className="sm:col-span-2"
                            label="Business address"
                            value={location}
                            onChange={changeLocation}
                            errors={errors}
                            withHiddenInputs
                        />

                        <div className="sm:col-span-2">
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                Save & continue
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </OnboardingShell>
    );
}
