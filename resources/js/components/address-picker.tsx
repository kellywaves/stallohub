import { lazy, Suspense } from 'react';
import { useIsClient } from '@/hooks/use-is-client';
import { cn } from '@/lib/utils';

const MapboxAddressPicker = lazy(() => import('./mapbox-address-picker'));

export type AddressValue = {
    address: string;
    city: string;
    region: string;
    country: string;
    latitude: number | null;
    longitude: number | null;
    mapbox_id: string;
};

export const emptyAddress: AddressValue = {
    address: '',
    city: '',
    region: '',
    country: '',
    latitude: null,
    longitude: null,
    mapbox_id: '',
};

/**
 * Mapbox renders its suggestions in a portal on <body>. Pass this to a Radix dialog's
 * `onInteractOutside` so picking a suggestion doesn't close the dialog.
 */
export function keepOpenForAddressSuggestions(event: Event): void {
    if (
        event.target instanceof Element &&
        event.target.closest('mapbox-search-listbox')
    ) {
        event.preventDefault();
    }
}

export function formatAddress(value: AddressValue): string {
    return [value.address, value.city, value.region, value.country]
        .filter(Boolean)
        .join(', ');
}

const addressFields = [
    'address',
    'city',
    'region',
    'country',
    'latitude',
    'longitude',
    'mapbox_id',
] as const satisfies ReadonlyArray<keyof AddressValue>;

/**
 * Reads a stored location, such as a customer or an order's `delivery_` columns.
 */
export function addressFromRecord(
    record: object | null | undefined,
    prefix = '',
): AddressValue {
    const source = (record ?? {}) as Record<string, unknown>;
    const text = (field: string) =>
        (source[`${prefix}${field}`] as string | null) ?? '';
    const coordinate = (field: string) => {
        const raw = source[`${prefix}${field}`];

        return raw === null || raw === undefined || raw === ''
            ? null
            : Number(raw);
    };

    return {
        address: text('address'),
        city: text('city'),
        region: text('region'),
        country: text('country'),
        latitude: coordinate('latitude'),
        longitude: coordinate('longitude'),
        mapbox_id: text('mapbox_id'),
    };
}

export interface AddressPickerProps {
    value: AddressValue;
    onChange: (value: AddressValue) => void;
    /** Form errors, looked up as `${prefix}${field}`. */
    errors?: Partial<Record<string, string>>;
    /** Field name prefix, e.g. `delivery_` for orders. */
    prefix?: string;
    /** Render hidden inputs so an uncontrolled Inertia `<Form>` submits the location. */
    withHiddenInputs?: boolean;
    label?: string;
    className?: string;
}

/**
 * Address search with a map, filled from Mapbox. Mapbox itself (~550 KB gzipped) is only
 * downloaded when a picker renders, so pages that merely import this stay light.
 */
export default function AddressPicker(props: AddressPickerProps) {
    const { value, prefix = '', withHiddenInputs = false, className } = props;
    const isClient = useIsClient();
    const placeholder = (
        <div
            className={cn(
                'h-[26rem] animate-pulse rounded-lg bg-muted',
                className,
            )}
        />
    );

    return (
        <>
            {withHiddenInputs &&
                addressFields.map((field) => (
                    <input
                        key={field}
                        type="hidden"
                        name={`${prefix}${field}`}
                        value={value[field] ?? ''}
                    />
                ))}
            {/* Mapbox only runs in the browser; SSR renders the placeholder. */}
            <Suspense fallback={placeholder}>
                {isClient ? <MapboxAddressPicker {...props} /> : placeholder}
            </Suspense>
        </>
    );
}
