import type { SearchBoxFeatureSuggestion } from '@mapbox/search-js-core';
import { SearchBox, useSearchBoxCore } from '@mapbox/search-js-react';
import mapboxgl from 'mapbox-gl';
import 'mapbox-gl/dist/mapbox-gl.css';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { LocateFixed } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import { formatAddress } from './address-picker';
import type { AddressPickerProps, AddressValue } from './address-picker';

const accessToken: string = import.meta.env.VITE_MAPBOX_ACCESS_TOKEN ?? '';

/** Accra, as [longitude, latitude]. Results are ranked toward it without excluding other countries. */
const defaultCenter: [number, number] = [-0.187, 5.6037];

const mapStyles = {
    light: 'mapbox://styles/mapbox/streets-v12',
    dark: 'mapbox://styles/mapbox/dark-v11',
} as const;

/**
 * Flattens a Search Box feature into the address columns we store.
 * City falls back through locality and district because Mapbox coverage of `place` varies by country.
 */
export function addressFromFeature(
    feature: SearchBoxFeatureSuggestion,
): AddressValue {
    const { properties } = feature;
    const { context } = properties;

    return {
        address: properties.address || properties.name,
        city:
            context.place?.name ??
            context.locality?.name ??
            context.district?.name ??
            '',
        region: context.region?.name ?? '',
        country: context.country?.country_code?.toUpperCase() ?? '',
        latitude: properties.coordinates.latitude,
        longitude: properties.coordinates.longitude,
        mapbox_id: properties.mapbox_id,
    };
}

/**
 * Mapbox-backed address search with a draggable pin. City, region and country are
 * read-only: they only ever come from a Mapbox result so they stay consistent.
 */
export default function MapboxAddressPicker({
    value,
    onChange,
    errors = {},
    prefix = '',
    label = 'Address',
    className,
}: AddressPickerProps) {
    const { resolvedAppearance } = useAppearance();
    const searchBoxCore = useSearchBoxCore({ accessToken });
    const [searchText, setSearchText] = useState(() => formatAddress(value));
    const [shownMapboxId, setShownMapboxId] = useState(value.mapbox_id);

    // The location can also be replaced from outside (e.g. choosing a customer), so the
    // search box follows whichever Mapbox result is current.
    if (value.mapbox_id !== shownMapboxId) {
        setShownMapboxId(value.mapbox_id);
        setSearchText(formatAddress(value));
    }
    const [isLocating, setIsLocating] = useState(false);
    const [locateError, setLocateError] = useState<string | null>(null);

    const containerRef = useRef<HTMLDivElement>(null);
    const mapRef = useRef<mapboxgl.Map | null>(null);
    const markerRef = useRef<mapboxgl.Marker | null>(null);

    const errorFor = (field: keyof AddressValue) => errors[`${prefix}${field}`];
    const { latitude, longitude } = value;
    const hasLocation = latitude !== null && longitude !== null;

    const select = (feature: SearchBoxFeatureSuggestion) => {
        setLocateError(null);
        onChange(addressFromFeature(feature));
    };

    /**
     * Reverse-geocodes a point and fills every field from it, keeping the exact
     * coordinates rather than the snapped Mapbox ones.
     */
    const locateAt = async (lng: number, lat: number): Promise<boolean> => {
        setIsLocating(true);
        setLocateError(null);

        try {
            const response = await searchBoxCore.reverse(
                { lng, lat },
                { limit: 1 },
            );
            const [feature] = response.features;

            if (!feature) {
                throw new Error('No address found');
            }
            onChange({
                ...addressFromFeature(feature),
                latitude: lat,
                longitude: lng,
            });

            return true;
        } catch {
            setLocateError("We couldn't find an address at that spot.");

            return false;
        } finally {
            setIsLocating(false);
        }
    };

    const onMarkerDragEnd = useEffectEvent(
        async (position: mapboxgl.LngLat) => {
            const located = await locateAt(position.lng, position.lat);

            if (!located && hasLocation) {
                markerRef.current?.setLngLat([longitude, latitude]);
            }
        },
    );

    const locateCurrentPosition = () => {
        if (!('geolocation' in navigator)) {
            setLocateError("This browser can't share its location.");

            return;
        }

        setIsLocating(true);
        setLocateError(null);

        navigator.geolocation.getCurrentPosition(
            (position) =>
                void locateAt(
                    position.coords.longitude,
                    position.coords.latitude,
                ),
            (error) => {
                setIsLocating(false);
                setLocateError(
                    error.code === error.PERMISSION_DENIED
                        ? 'Location access was blocked. Allow it in your browser settings, or search instead.'
                        : "We couldn't get your location. Try again or search instead.",
                );
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
        );
    };

    useEffect(() => {
        if (!containerRef.current) {
            return;
        }

        const map = new mapboxgl.Map({
            accessToken,
            container: containerRef.current,
            style: mapStyles.light,
            center: defaultCenter,
            zoom: 11,
        });
        map.addControl(new mapboxgl.NavigationControl({ showCompass: false }));

        const marker = new mapboxgl.Marker({ draggable: true });
        marker.on('dragend', () => onMarkerDragEnd(marker.getLngLat()));

        mapRef.current = map;
        markerRef.current = marker;

        const resizeObserver = new ResizeObserver(() => map.resize());
        resizeObserver.observe(containerRef.current);

        return () => {
            resizeObserver.disconnect();
            map.remove();
            mapRef.current = null;
            markerRef.current = null;
        };
    }, []);

    useEffect(() => {
        mapRef.current?.setStyle(mapStyles[resolvedAppearance]);
    }, [resolvedAppearance]);

    useEffect(() => {
        const map = mapRef.current;
        const marker = markerRef.current;

        if (!map || !marker) {
            return;
        }

        if (latitude === null || longitude === null) {
            marker.remove();

            return;
        }

        marker.setLngLat([longitude, latitude]).addTo(map);
        map.flyTo({
            center: [longitude, latitude],
            zoom: Math.max(map.getZoom(), 15),
        });
    }, [latitude, longitude]);

    return (
        <div className={cn('grid gap-4', className)}>
            <div className="grid gap-2">
                <div className="flex items-center justify-between gap-2">
                    <Label>{label}</Label>
                    <Button
                        type="button"
                        variant="link"
                        size="sm"
                        className="h-auto px-0"
                        disabled={isLocating}
                        onClick={locateCurrentPosition}
                    >
                        <LocateFixed />
                        Use my location
                    </Button>
                </div>
                <SearchBox
                    accessToken={accessToken}
                    value={searchText}
                    onChange={setSearchText}
                    onRetrieve={(response) => {
                        const [feature] = response.features;

                        if (feature) {
                            select(feature);
                        }
                    }}
                    options={{ language: 'en', proximity: defaultCenter }}
                    placeholder="Search for the address or place"
                    theme={{
                        variables: {
                            fontFamily: 'inherit',
                            unit: '14px',
                            colorText: 'var(--foreground)',
                            colorPrimary: 'var(--primary)',
                            colorBackground: 'var(--popover)',
                            colorBackgroundHover: 'var(--primary)',
                            border: '1px solid var(--border)',
                            borderRadius: 'var(--radius)',
                            boxShadow: 'none',
                        },
                        cssText:
                            '.Input::placeholder { color: var(--muted-foreground); opacity: 1; }' +
                            '.Input:focus { color: var(--muted-foreground); opacity: 1; }',
                    }}
                />
                <InputError
                    message={errorFor('address') ?? errorFor('mapbox_id')}
                />
            </div>

            <div className="relative overflow-hidden rounded-lg border">
                <div ref={containerRef} className="h-64 w-full" />
                {isLocating && (
                    <div className="absolute inset-0 flex items-center justify-center bg-background/50">
                        <Spinner />
                    </div>
                )}
            </div>
            <p className="-mt-2 text-xs text-muted-foreground">
                {hasLocation
                    ? 'Drag the pin to adjust the exact spot.'
                    : 'Pick a result above to place the pin.'}
            </p>
            <InputError message={locateError ?? undefined} />

            <div className="grid gap-4 sm:grid-cols-3">
                <ReadOnlyField
                    label="City"
                    value={value.city}
                    error={errorFor('city')}
                />
                <ReadOnlyField
                    label="Region"
                    value={value.region}
                    error={errorFor('region')}
                />
                <ReadOnlyField
                    label="Country"
                    value={value.country}
                    error={errorFor('country')}
                />
            </div>
        </div>
    );
}

function ReadOnlyField({
    label,
    value,
    error,
}: {
    label: string;
    value: string;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label>{label}</Label>
            <Input value={value} placeholder="—" readOnly tabIndex={-1} />
            <InputError message={error} />
        </div>
    );
}
