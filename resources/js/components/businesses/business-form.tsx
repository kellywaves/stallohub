import { Form } from '@inertiajs/react';
import { ImageIcon, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ChangeEvent, ReactNode } from 'react';
import AddressPicker, { addressFromRecord } from '@/components/address-picker';
import type { AddressValue } from '@/components/address-picker';
import type { Option } from '@/components/admin/businesses/types';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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
import type { RouteFormDefinition } from '@/wayfinder';

export type EditableBusiness = {
    id: string;
    name: string;
    slug: string;
    type: string | null;
    description: string | null;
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
    logo_url: string | null;
};

interface Props {
    business: EditableBusiness;
    businessTypes: Option[];
    action: RouteFormDefinition<'post'>;
    submitLabel?: string;
}

/**
 * The business details form, shared by Settings → Business and the admin edit page.
 */
export default function BusinessForm({
    business,
    businessTypes,
    action,
    submitLabel = 'Save changes',
}: Props) {
    const [location, setLocation] = useState(() => addressFromRecord(business));
    const [currency, setCurrency] = useState(business.currency ?? '');
    const [preview, setPreview] = useState<string | null>(business.logo_url);
    const [removeLogo, setRemoveLogo] = useState(false);
    const fileInput = useRef<HTMLInputElement>(null);

    useEffect(() => {
        return () => {
            if (preview?.startsWith('blob:')) {
                URL.revokeObjectURL(preview);
            }
        };
    }, [preview]);

    const changeLocation = (next: AddressValue) => {
        setLocation(next);
        setCurrency((current) => currencyForCountry(next.country) ?? current);
    };

    const chooseLogo = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];

        if (file) {
            setPreview(URL.createObjectURL(file));
            setRemoveLogo(false);
        }
    };

    const clearLogo = () => {
        if (fileInput.current) {
            fileInput.current.value = '';
        }

        setPreview(null);
        setRemoveLogo(business.logo_url !== null);
    };

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            disableWhileProcessing
            className="grid gap-6 sm:grid-cols-2"
        >
            {({ errors, processing, progress }) => (
                <>
                    <div className="flex items-center gap-4 sm:col-span-2">
                        <div className="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-muted">
                            {preview ? (
                                <img
                                    src={preview}
                                    alt=""
                                    className="size-full object-contain"
                                />
                            ) : (
                                <ImageIcon className="size-6 text-muted-foreground" />
                            )}
                        </div>
                        <div className="grid flex-1 gap-2">
                            <Label htmlFor="logo">
                                Logo{' '}
                                <span className="font-normal text-muted-foreground">
                                    (JPG, PNG or WebP, up to 2 MB)
                                </span>
                            </Label>
                            <div className="flex gap-2">
                                <Input
                                    ref={fileInput}
                                    id="logo"
                                    name="logo"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={chooseLogo}
                                />
                                {preview && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        title="Remove logo"
                                        onClick={clearLogo}
                                    >
                                        <X className="size-4" />
                                    </Button>
                                )}
                            </div>
                            {progress && (
                                <progress
                                    value={progress.percentage}
                                    max="100"
                                    className="h-1 w-full"
                                />
                            )}
                            <InputError message={errors.logo} />
                        </div>
                        <input
                            type="hidden"
                            name="remove_logo"
                            value={removeLogo ? '1' : '0'}
                        />
                    </div>

                    <Field
                        label="Business name"
                        htmlFor="name"
                        error={errors.name}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={business.name}
                            required
                        />
                    </Field>

                    <Field
                        label="Business type"
                        htmlFor="type"
                        error={errors.type}
                    >
                        <NativeSelect
                            id="type"
                            name="type"
                            defaultValue={business.type ?? ''}
                            className="w-full"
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
                    </Field>

                    <Field
                        label="Business email"
                        htmlFor="email"
                        error={errors.email}
                    >
                        <Input
                            id="email"
                            name="email"
                            type="email"
                            defaultValue={business.email}
                            required
                        />
                    </Field>

                    <Field
                        label="Business phone"
                        htmlFor="phone"
                        error={errors.phone}
                        optional
                    >
                        <Input
                            id="phone"
                            name="phone"
                            type="tel"
                            defaultValue={business.phone ?? ''}
                        />
                    </Field>

                    <Field
                        label="Currency"
                        htmlFor="currency"
                        error={errors.currency}
                    >
                        <Input
                            id="currency"
                            name="currency"
                            value={currency}
                            onChange={(event) =>
                                setCurrency(event.target.value.toUpperCase())
                            }
                            maxLength={3}
                            required
                        />
                    </Field>

                    <AddressPicker
                        className="sm:col-span-2"
                        value={location}
                        onChange={changeLocation}
                        errors={errors}
                        withHiddenInputs
                    />

                    <Field
                        label="Description"
                        htmlFor="description"
                        error={errors.description}
                        optional
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id="description"
                            name="description"
                            rows={3}
                            defaultValue={business.description ?? ''}
                        />
                    </Field>

                    <div className="sm:col-span-2">
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            {submitLabel}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

function Field({
    label,
    htmlFor,
    error,
    optional = false,
    className,
    children,
}: {
    label: string;
    htmlFor: string;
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
