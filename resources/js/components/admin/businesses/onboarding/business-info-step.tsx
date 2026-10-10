import type { Option } from '@/components/admin/businesses/types';
import AddressPicker from '@/components/address-picker';
import type { AddressValue } from '@/components/address-picker';
import { Input } from '@/components/ui/input';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import FormField from './form-field';
import ImagePicker from './image-picker';
import type {
    FieldBinder,
    ImageName,
    ImagePreviews,
    OnboardingFormProps,
} from './types';

interface Props {
    form: OnboardingFormProps;
    field: FieldBinder;
    businessTypes: Option[];
    previews: ImagePreviews;
    onImageChange: (name: ImageName, file: File | null) => void;
    onAddressChange: (address: AddressValue) => void;
}

export default function BusinessInfoStep({
    form,
    field,
    businessTypes,
    previews,
    onImageChange,
    onAddressChange,
}: Props) {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <ImagePicker
                name="cover"
                label="Cover image"
                hint="JPG, PNG or WebP, up to 4 MB. Wide images (3:1) work best."
                preview={previews.cover}
                error={form.errors.cover}
                onChange={(file) => onImageChange('cover', file)}
                wide
            />

            <ImagePicker
                name="logo"
                label="Logo"
                hint="JPG, PNG or WebP, up to 2 MB"
                preview={previews.logo}
                error={form.errors.logo}
                onChange={(file) => onImageChange('logo', file)}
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
                <NativeSelect {...field('type')} className="w-full">
                    <NativeSelectOption value="">
                        Select a type
                    </NativeSelectOption>
                    {businessTypes.map((type) => (
                        <NativeSelectOption key={type.value} value={type.value}>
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
                onChange={onAddressChange}
                errors={form.errors}
            />

            <FormField
                label="Currency"
                htmlFor="currency"
                error={form.errors.currency}
            >
                <Input {...field('currency')} maxLength={3} />
            </FormField>

            <FormField
                label="Description"
                htmlFor="description"
                error={form.errors.description}
                optional
                className="sm:col-span-2"
            >
                <Textarea {...field('description')} rows={3} />
            </FormField>
        </div>
    );
}
