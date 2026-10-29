import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import BusinessInfoStep from '@/components/admin/businesses/onboarding/business-info-step';
import OwnerStep from '@/components/admin/businesses/onboarding/owner-step';
import ReviewStep from '@/components/admin/businesses/onboarding/review-step';
import StepIndicator from '@/components/admin/businesses/onboarding/step-indicator';
import {
    reviewStep,
    steps,
} from '@/components/admin/businesses/onboarding/steps';
import type {
    FieldBinder,
    FieldName,
    ImageName,
    OnboardingForm,
} from '@/components/admin/businesses/onboarding/types';
import { useImagePreviews } from '@/components/admin/businesses/onboarding/use-image-previews';
import type { Option } from '@/components/admin/businesses/types';
import type { AddressValue } from '@/components/address-picker';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { currencyForCountry } from '@/lib/currency';
import {
    create as businessesCreate,
    index as businessesIndex,
    store as businessesStore,
} from '@/routes/admin/businesses';

interface Props {
    businessTypes: Option[];
}

export default function CreateBusiness({ businessTypes }: Props) {
    const [step, setStep] = useState(0);
    const form = useForm<OnboardingForm>({
        name: '',
        type: '',
        description: '',
        email: '',
        phone: '',
        address: '',
        city: '',
        region: '',
        country: '',
        latitude: null,
        longitude: null,
        mapbox_id: '',
        currency: 'GHS',
        owner_name: '',
        owner_email: '',
        owner_phone: '',
        logo: null,
        cover: null,
    });
    const [previews, preview] = useImagePreviews();

    const chooseImage = (name: ImageName, file: File | null) => {
        form.setData(name, file);
        form.clearErrors(name);
        preview(name, file);
    };

    const missingRequiredFields = (index: number): FieldName[] =>
        steps[index].required.filter(
            (field) => String(form.data[field] ?? '').trim() === '',
        );

    const goNext = () => {
        const missing = missingRequiredFields(step);

        if (missing.length > 0) {
            form.setError(
                Object.fromEntries(
                    missing.map((field) => [
                        field,
                        field === 'mapbox_id'
                            ? 'Pick an address from the search results.'
                            : 'This field is required.',
                    ]),
                ) as Partial<Record<FieldName, string>>,
            );

            return;
        }

        form.clearErrors(...steps[step].fields);
        setStep((current) => Math.min(current + 1, reviewStep));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (step !== reviewStep) {
            goNext();

            return;
        }

        form.post(businessesStore.url(), {
            forceFormData: true,
            onError: (errors) => {
                const firstStepWithError = steps.findIndex((candidate) =>
                    candidate.fields.some((field) => field in errors),
                );

                if (firstStepWithError !== -1) {
                    setStep(firstStepWithError);
                }
            },
        });
    };

    const field: FieldBinder = (name) => ({
        id: name,
        name,
        value: form.data[name],
        onChange: (event) => form.setData(name, event.target.value),
    });

    const changeAddress = (address: AddressValue) => {
        form.setData((data) => ({
            ...data,
            ...address,
            currency: currencyForCountry(address.country) ?? data.currency,
        }));
        form.clearErrors(
            'address',
            'city',
            'region',
            'country',
            'latitude',
            'longitude',
            'mapbox_id',
        );
    };

    return (
        <>
            <Head title="Onboard Business" />

            <div className="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Onboard a business"
                    description="Create a business on a merchant's behalf. It stays pending until the owner accepts the invitation."
                    variant='default'
                />

                <StepIndicator step={step} />

                <Card className="w-full">
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-6">
                            {step === 0 && (
                                <BusinessInfoStep
                                    form={form}
                                    field={field}
                                    businessTypes={businessTypes}
                                    previews={previews}
                                    onImageChange={chooseImage}
                                    onAddressChange={changeAddress}
                                />
                            )}

                            {step === 1 && (
                                <OwnerStep form={form} field={field} />
                            )}

                            {step === reviewStep && (
                                <ReviewStep
                                    data={form.data}
                                    businessTypes={businessTypes}
                                    previews={previews}
                                    onEditStep={setStep}
                                />
                            )}

                            <div className="flex justify-between gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={step === 0 || form.processing}
                                    onClick={() =>
                                        setStep((current) => current - 1)
                                    }
                                >
                                    Back
                                </Button>

                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    {form.processing && <Spinner />}
                                    {step === reviewStep
                                        ? 'Create business & send invitation'
                                        : 'Continue'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

CreateBusiness.layout = {
    breadcrumbs: [
        { title: 'Businesses', href: businessesIndex() },
        { title: 'Onboard', href: businessesCreate() },
    ],
};
