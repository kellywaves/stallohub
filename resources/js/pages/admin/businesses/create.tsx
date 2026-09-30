import { Head, useForm } from '@inertiajs/react';
import { Check, ImageIcon, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ChangeEvent, FormEvent, ReactNode } from 'react';
import type { Option } from '@/components/admin/businesses/types';
import AddressPicker from '@/components/address-picker';
import type { AddressValue } from '@/components/address-picker';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { currencyForCountry } from '@/lib/currency';
import { cn } from '@/lib/utils';
import {
    create as businessesCreate,
    index as businessesIndex,
    store as businessesStore,
} from '@/routes/admin/businesses';

type OnboardingForm = {
    name: string;
    type: string;
    description: string;
    email: string;
    phone: string;
    address: string;
    city: string;
    region: string;
    country: string;
    latitude: number | null;
    longitude: number | null;
    mapbox_id: string;
    currency: string;
    owner_name: string;
    owner_email: string;
    owner_phone: string;
    logo: File | null;
    cover: File | null;
};

type FieldName = keyof OnboardingForm;

type TextFieldName = Exclude<
    FieldName,
    'latitude' | 'longitude' | 'logo' | 'cover'
>;

const steps: Array<{
    title: string;
    fields: FieldName[];
    required: FieldName[];
}> = [
    {
        title: 'Business information',
        fields: [
            'name',
            'type',
            'description',
            'email',
            'phone',
            'address',
            'city',
            'region',
            'country',
            'latitude',
            'longitude',
            'mapbox_id',
            'currency',
            'logo',
            'cover',
        ],
        required: ['name', 'type', 'email', 'mapbox_id', 'currency'],
    },
    {
        title: 'Assign owner',
        fields: ['owner_name', 'owner_email', 'owner_phone'],
        required: ['owner_name', 'owner_email'],
    },
    {
        title: 'Review',
        fields: [],
        required: [],
    },
];

const reviewStep = steps.length - 1;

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
    const logoPreview = previews.logo;
    const coverPreview = previews.cover;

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

    const field = (name: TextFieldName) => ({
        id: name,
        name,
        value: form.data[name],
        onChange: (
            event: React.ChangeEvent<
                HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement
            >,
        ) => form.setData(name, event.target.value),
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

    const selectedTypeLabel =
        businessTypes.find((type) => type.value === form.data.type)?.label ??
        '—';

    return (
        <>
            <Head title="Onboard Business" />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <Heading
                    title="Onboard a business"
                    description="Create a business on a merchant's behalf. It stays pending until the owner accepts the invitation."
                />

                <ol className="flex flex-wrap gap-2">
                    {steps.map((candidate, index) => (
                        <li
                            key={candidate.title}
                            className={cn(
                                'flex items-center gap-2 rounded-full border px-3 py-1 text-sm',
                                index === step &&
                                    'border-primary bg-primary text-primary-foreground',
                                index < step && 'text-muted-foreground',
                            )}
                        >
                            {index < step ? (
                                <Check className="size-3.5" />
                            ) : (
                                <span className="text-xs">{index + 1}</span>
                            )}
                            {candidate.title}
                        </li>
                    ))}
                </ol>

                <Card className="max-w-2xl">
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-6">
                            {step === 0 && (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <ImagePicker
                                        name="cover"
                                        label="Cover image"
                                        hint="JPG, PNG or WebP, up to 4 MB. Wide images (3:1) work best."
                                        preview={coverPreview}
                                        error={form.errors.cover}
                                        onChange={(file) =>
                                            chooseImage('cover', file)
                                        }
                                        wide
                                    />

                                    <ImagePicker
                                        name="logo"
                                        label="Logo"
                                        hint="JPG, PNG or WebP, up to 2 MB"
                                        preview={logoPreview}
                                        error={form.errors.logo}
                                        onChange={(file) =>
                                            chooseImage('logo', file)
                                        }
                                    />

                                    <FormField
                                        label="Business name"
                                        htmlFor="name"
                                        error={form.errors.name}
                                        className="sm:col-span-2"
                                    >
                                        <Input
                                            {...field('name')}
                                            placeholder="Kofi Threads"
                                            autoFocus
                                        />
                                    </FormField>

                                    <FormField
                                        label="Business type"
                                        htmlFor="type"
                                        error={form.errors.type}
                                    >
                                        <NativeSelect
                                            {...field('type')}
                                            className="w-full"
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
                                    </FormField>

                                    <FormField
                                        label="Business email"
                                        htmlFor="email"
                                        error={form.errors.email}
                                    >
                                        <Input
                                            {...field('email')}
                                            type="email"
                                            placeholder="hello@kofithreads.com"
                                        />
                                    </FormField>

                                    <FormField
                                        label="Business phone"
                                        htmlFor="phone"
                                        error={form.errors.phone}
                                        optional
                                    >
                                        <Input
                                            {...field('phone')}
                                            type="tel"
                                            placeholder="024 000 0000"
                                        />
                                    </FormField>

                                    <AddressPicker
                                        className="sm:col-span-2"
                                        value={{
                                            address: form.data.address,
                                            city: form.data.city,
                                            region: form.data.region,
                                            country: form.data.country,
                                            latitude: form.data.latitude,
                                            longitude: form.data.longitude,
                                            mapbox_id: form.data.mapbox_id,
                                        }}
                                        onChange={changeAddress}
                                        errors={form.errors}
                                    />

                                    <FormField
                                        label="Currency"
                                        htmlFor="currency"
                                        error={form.errors.currency}
                                    >
                                        <Input
                                            {...field('currency')}
                                            maxLength={3}
                                        />
                                    </FormField>

                                    <FormField
                                        label="Description"
                                        htmlFor="description"
                                        error={form.errors.description}
                                        optional
                                        className="sm:col-span-2"
                                    >
                                        <Textarea
                                            {...field('description')}
                                            rows={3}
                                        />
                                    </FormField>
                                </div>
                            )}

                            {step === 1 && (
                                <div className="grid gap-4">
                                    <p className="text-sm text-muted-foreground">
                                        We'll email this person a link to
                                        activate the business. If they already
                                        have an account, they'll accept after
                                        logging in.
                                    </p>

                                    <FormField
                                        label="Owner name"
                                        htmlFor="owner_name"
                                        error={form.errors.owner_name}
                                    >
                                        <Input
                                            {...field('owner_name')}
                                            placeholder="Kofi Mensah"
                                            autoFocus
                                        />
                                    </FormField>

                                    <FormField
                                        label="Owner email"
                                        htmlFor="owner_email"
                                        error={form.errors.owner_email}
                                    >
                                        <Input
                                            {...field('owner_email')}
                                            type="email"
                                            placeholder="kofi@example.com"
                                        />
                                    </FormField>

                                    <FormField
                                        label="Owner phone"
                                        htmlFor="owner_phone"
                                        error={form.errors.owner_phone}
                                        optional
                                    >
                                        <Input
                                            {...field('owner_phone')}
                                            type="tel"
                                            placeholder="024 111 1111"
                                        />
                                    </FormField>

                                    {form.data.email !== '' &&
                                        form.data.owner_email === '' && (
                                            <Button
                                                type="button"
                                                variant="link"
                                                className="justify-self-start px-0"
                                                onClick={() =>
                                                    form.setData(
                                                        'owner_email',
                                                        form.data.email,
                                                    )
                                                }
                                            >
                                                Use the business email (
                                                {form.data.email})
                                            </Button>
                                        )}
                                </div>
                            )}

                            {step === reviewStep && (
                                <div className="grid gap-6">
                                    {(coverPreview || logoPreview) && (
                                        <div className="relative pb-8">
                                            <div className="aspect-[3/1] overflow-hidden rounded-lg border bg-muted">
                                                {coverPreview && (
                                                    <img
                                                        src={coverPreview}
                                                        alt="Cover preview"
                                                        className="size-full object-cover"
                                                    />
                                                )}
                                            </div>
                                            {logoPreview && (
                                                <img
                                                    src={logoPreview}
                                                    alt="Logo preview"
                                                    className="absolute bottom-0 left-4 size-16 rounded-lg border-2 border-background bg-background object-contain"
                                                />
                                            )}
                                        </div>
                                    )}

                                    <ReviewSection
                                        title="Business"
                                        onEdit={() => setStep(0)}
                                    >
                                        <ReviewRow
                                            label="Name"
                                            value={form.data.name}
                                        />
                                        <ReviewRow
                                            label="Type"
                                            value={selectedTypeLabel}
                                        />
                                        <ReviewRow
                                            label="Email"
                                            value={form.data.email}
                                        />
                                        <ReviewRow
                                            label="Phone"
                                            value={form.data.phone}
                                        />
                                        <ReviewRow
                                            label="Location"
                                            value={[
                                                form.data.address,
                                                form.data.city,
                                                form.data.region,
                                                form.data.country,
                                            ]
                                                .filter(Boolean)
                                                .join(', ')}
                                        />
                                        <ReviewRow
                                            label="Currency"
                                            value={form.data.currency}
                                        />
                                    </ReviewSection>

                                    <ReviewSection
                                        title="Owner"
                                        onEdit={() => setStep(1)}
                                    >
                                        <ReviewRow
                                            label="Name"
                                            value={form.data.owner_name}
                                        />
                                        <ReviewRow
                                            label="Email"
                                            value={form.data.owner_email}
                                        />
                                        <ReviewRow
                                            label="Phone"
                                            value={form.data.owner_phone}
                                        />
                                    </ReviewSection>

                                    <p className="text-sm text-muted-foreground">
                                        The business will be created as{' '}
                                        <strong>pending</strong> and an
                                        invitation valid for 7 days will be sent
                                        to {form.data.owner_email}.
                                    </p>
                                </div>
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

type ImageName = 'logo' | 'cover';

/**
 * Temporary URLs to preview the picked images. Each is released when replaced or when the
 * page closes.
 */
function useImagePreviews() {
    const [previews, setPreviews] = useState<Record<ImageName, string | null>>({
        logo: null,
        cover: null,
    });
    const latest = useRef(previews);

    useEffect(() => {
        latest.current = previews;
    }, [previews]);

    useEffect(
        () => () =>
            Object.values(latest.current).forEach(
                (url) => url && URL.revokeObjectURL(url),
            ),
        [],
    );

    const preview = (name: ImageName, file: File | null) =>
        setPreviews((current) => {
            if (current[name]) {
                URL.revokeObjectURL(current[name]);
            }

            return {
                ...current,
                [name]: file ? URL.createObjectURL(file) : null,
            };
        });

    return [previews, preview] as const;
}

function ImagePicker({
    name,
    label,
    hint,
    preview,
    error,
    onChange,
    wide = false,
}: {
    name: ImageName;
    label: string;
    hint: string;
    preview: string | null;
    error?: string;
    onChange: (file: File | null) => void;
    wide?: boolean;
}) {
    const fileInput = useRef<HTMLInputElement>(null);

    const choose = (event: ChangeEvent<HTMLInputElement>) =>
        onChange(event.target.files?.[0] ?? null);

    const clear = () => {
        if (fileInput.current) {
            fileInput.current.value = '';
        }

        onChange(null);
    };

    return (
        <div
            className={cn(
                'sm:col-span-2',
                wide ? 'grid gap-3' : 'flex items-center gap-4',
            )}
        >
            <div
                className={cn(
                    'flex shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-muted',
                    wide ? 'aspect-[3/1] w-full' : 'size-20',
                )}
            >
                {preview ? (
                    <img
                        src={preview}
                        alt=""
                        className={cn(
                            'size-full',
                            wide ? 'object-cover' : 'object-contain',
                        )}
                    />
                ) : (
                    <ImageIcon className="size-6 text-muted-foreground" />
                )}
            </div>
            <div className="grid flex-1 gap-2">
                <Label htmlFor={name}>
                    {label}{' '}
                    <span className="font-normal text-muted-foreground">
                        (optional · {hint})
                    </span>
                </Label>
                <div className="flex gap-2">
                    <Input
                        ref={fileInput}
                        id={name}
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        onChange={choose}
                    />
                    {preview && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            title={`Remove ${label.toLowerCase()}`}
                            onClick={clear}
                        >
                            <X className="size-4" />
                        </Button>
                    )}
                </div>
                <InputError message={error} />
            </div>
        </div>
    );
}

function FormField({
    label,
    htmlFor,
    error,
    optional = false,
    className,
    children,
}: {
    label: string;
    htmlFor: FieldName;
    error?: string;
    optional?: boolean;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid gap-2', className)}>
            <Label htmlFor={htmlFor}>
                {label}
                {optional && (
                    <span className="font-normal text-muted-foreground">
                        {' '}
                        (optional)
                    </span>
                )}
            </Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

function ReviewSection({
    title,
    onEdit,
    children,
}: {
    title: string;
    onEdit: () => void;
    children: ReactNode;
}) {
    return (
        <section className="grid gap-2">
            <div className="flex items-center justify-between">
                <h3 className="font-medium">{title}</h3>
                <Button type="button" variant="link" size="sm" onClick={onEdit}>
                    Edit
                </Button>
            </div>
            <dl className="grid gap-1 rounded-lg border p-4 text-sm">
                {children}
            </dl>
        </section>
    );
}

function ReviewRow({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid grid-cols-3 gap-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="col-span-2 break-words">{value || '—'}</dd>
        </div>
    );
}

CreateBusiness.layout = {
    breadcrumbs: [
        { title: 'Businesses', href: businessesIndex() },
        { title: 'Onboard', href: businessesCreate() },
    ],
};
