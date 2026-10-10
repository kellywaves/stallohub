import type { InertiaFormProps } from '@inertiajs/react';
import type { ChangeEvent } from 'react';

export type OnboardingForm = {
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

export type OnboardingFormProps = InertiaFormProps<OnboardingForm>;

export type FieldName = keyof OnboardingForm;

export type TextFieldName = Exclude<
    FieldName,
    'latitude' | 'longitude' | 'logo' | 'cover'
>;

export type ImageName = 'logo' | 'cover';

export type ImagePreviews = Record<ImageName, string | null>;

/**
 * Binds a text input to its form field.
 */
export type FieldBinder = (name: TextFieldName) => {
    id: TextFieldName;
    name: TextFieldName;
    value: string;
    onChange: (
        event: ChangeEvent<
            HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement
        >,
    ) => void;
};
