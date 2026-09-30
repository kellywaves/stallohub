import { Form } from '@inertiajs/react';
import { ImageIcon, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ChangeEvent, ReactNode } from 'react';
import AddressPicker, { addressFromRecord } from '@/components/address-picker';
import type { AddressValue } from '@/components/address-picker';
import type { Option } from '@/components/admin/businesses/types';
import InputError from '@/components/input-error';
import { MobileActionBar } from '@/components/mobile/mobile-action-bar';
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
    cover_url: string | null;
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
    const changeLocation = (next: AddressValue) => {
        setLocation(next);
        setCurrency((current) => currencyForCountry(next.country) ?? current);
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
                    <ImageField
                        name="cover"
                        label="Cover image"
                        hint="JPG, PNG or WebP, up to 4 MB. Shown across the top of your store; wide images (3:1) work best."
                        currentUrl={business.cover_url}
                        error={errors.cover}
                        wide
                    />

                    <ImageField
                        name="logo"
                        label="Logo"
                        hint="JPG, PNG or WebP, up to 2 MB"
                        currentUrl={business.logo_url}
                        error={errors.logo}
                    />

                    {progress && (
                        <progress
                            value={progress.percentage}
                            max="100"
                            className="h-1 w-full sm:col-span-2"
                        />
                    )}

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

                    {/* On phones Save is pinned to the bottom instead: the form is long. */}
                    <div className="hidden sm:col-span-2 md:block">
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            {submitLabel}
                        </Button>
                    </div>

                    <MobileActionBar>
                        <Button
                            type="submit"
                            size="lg"
                            className="flex-1"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            {submitLabel}
                        </Button>
                    </MobileActionBar>
                </>
            )}
        </Form>
    );
}

/**
 * Picks a replacement image with a preview. The file input submits a new image; clearing an image
 * that was already saved sends remove_{name} so the server deletes it.
 */
export function ImageField({
    name,
    label,
    hint,
    currentUrl,
    error,
    wide = false,
}: {
    name: string;
    label: string;
    hint: string;
    currentUrl: string | null;
    error?: string;
    wide?: boolean;
}) {
    const [preview, setPreview] = useState<string | null>(currentUrl);
    const [remove, setRemove] = useState(false);
    const fileInput = useRef<HTMLInputElement>(null);

    useEffect(() => {
        return () => {
            if (preview?.startsWith('blob:')) {
                URL.revokeObjectURL(preview);
            }
        };
    }, [preview]);

    const choose = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];

        if (file) {
            setPreview(URL.createObjectURL(file));
            setRemove(false);
        }
    };

    const clear = () => {
        if (fileInput.current) {
            fileInput.current.value = '';
        }

        setPreview(null);
        setRemove(currentUrl !== null);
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
                        ({hint})
                    </span>
                </Label>
                <div className="flex gap-2">
                    <Input
                        ref={fileInput}
                        id={name}
                        name={name}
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
            <input
                type="hidden"
                name={`remove_${name}`}
                value={remove ? '1' : '0'}
            />
        </div>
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
