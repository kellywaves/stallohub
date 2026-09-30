import mapboxgl from 'mapbox-gl';
import type { GeoJSONSource, MapMouseEvent } from 'mapbox-gl';
import 'mapbox-gl/dist/mapbox-gl.css';
import { useEffect, useEffectEvent, useRef } from 'react';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import type { MapBounds, Shop } from './types';

const accessToken: string = import.meta.env.VITE_MAPBOX_ACCESS_TOKEN ?? '';

/** Accra, as [longitude, latitude]; only used when there are no shops to fit. */
const defaultCenter: [number, number] = [-0.187, 5.6037];

const mapStyles = {
    light: 'mapbox://styles/mapbox/streets-v12',
    dark: 'mapbox://styles/mapbox/dark-v11',
} as const;

const SOURCE = 'shops';
const PIN_COLOR = '#7c3aed';
const HIGHLIGHT_COLOR = '#f59e0b';

interface ShopsMapProps {
    shops: Shop[];
    highlightedSlug: string | null;
    onBoundsChange: (bounds: MapBounds) => void;
    visible?: boolean;
    className?: string;
}

function toFeatureCollection(
    shops: Shop[],
): GeoJSON.FeatureCollection<GeoJSON.Point> {
    return {
        type: 'FeatureCollection',
        features: shops.map((shop) => ({
            type: 'Feature',
            geometry: {
                type: 'Point',
                coordinates: [shop.longitude, shop.latitude],
            },
            properties: { slug: shop.slug },
        })),
    };
}

/**
 * Popup content is built from DOM nodes with textContent, never HTML strings, because shop
 * names and descriptions are written by merchants.
 */
function popupContent(shop: Shop): HTMLElement {
    const root = document.createElement('div');
    root.className = 'w-56 overflow-hidden rounded-lg text-sm text-neutral-900';

    if (shop.cover_url) {
        const cover = document.createElement('img');
        cover.src = shop.cover_url;
        cover.alt = '';
        cover.className = 'aspect-[3/1] w-full object-cover';
        root.append(cover);
    }

    const body = document.createElement('div');
    body.className = 'grid gap-1 p-3';

    const header = document.createElement('div');
    header.className = 'flex items-center gap-2';

    if (shop.logo_url) {
        const logo = document.createElement('img');
        logo.src = shop.logo_url;
        logo.alt = '';
        logo.className = 'size-8 shrink-0 rounded-md border object-contain';
        header.append(logo);
    }

    const name = document.createElement('p');
    name.className = 'font-semibold leading-tight';
    name.textContent = shop.name;
    header.append(name);
    body.append(header);

    const meta = [shop.type_label, shop.city].filter(Boolean).join(' · ');

    if (meta) {
        const details = document.createElement('p');
        details.className = 'text-xs text-neutral-500';
        details.textContent = meta;
        body.append(details);
    }

    const link = document.createElement('a');
    link.href = shop.store_url;
    link.className =
        'mt-1 rounded-md bg-violet-600 px-3 py-1.5 text-center text-xs font-medium text-white hover:bg-violet-700';
    link.textContent = 'Visit store →';
    body.append(link);

    root.append(body);

    return root;
}

/**
 * Shops as pins on a Mapbox map. Nearby pins merge into numbered clusters that zoom in when
 * tapped; a pin opens a card linking to that shop's store.
 */
export default function ShopsMap({
    shops,
    highlightedSlug,
    onBoundsChange,
    visible = true,
    className,
}: ShopsMapProps) {
    const { resolvedAppearance } = useAppearance();
    const containerRef = useRef<HTMLDivElement>(null);
    const mapRef = useRef<mapboxgl.Map | null>(null);
    const popupRef = useRef<mapboxgl.Popup | null>(null);
    const shopsRef = useRef(shops);
    const highlightedRef = useRef<string | null>(null);
    const hasFitted = useRef(false);
    const styleRef = useRef<string>(mapStyles[resolvedAppearance]);

    useEffect(() => {
        shopsRef.current = shops;
    }, [shops]);

    // A map in a hidden container (the mobile list view) has no real bounds to report.
    const hasSize = () => (containerRef.current?.clientWidth ?? 0) > 0;

    const reportBounds = useEffectEvent(() => {
        if (!hasSize()) {
            return;
        }

        const bounds = mapRef.current?.getBounds();

        if (bounds) {
            onBoundsChange({
                west: bounds.getWest(),
                south: bounds.getSouth(),
                east: bounds.getEast(),
                north: bounds.getNorth(),
            });
        }
    });

    const openShop = useEffectEvent((slug: string) => {
        const map = mapRef.current;
        const shop = shopsRef.current.find(
            (candidate) => candidate.slug === slug,
        );

        if (!map || !shop) {
            return;
        }

        popupRef.current?.remove();
        popupRef.current = new mapboxgl.Popup({
            offset: 12,
            maxWidth: 'none',
        })
            .setLngLat([shop.longitude, shop.latitude])
            .setDOMContent(popupContent(shop))
            .addTo(map);
    });

    /**
     * A style change wipes sources and layers, so they are (re)added on every style load.
     */
    const addShopLayers = useEffectEvent(() => {
        const map = mapRef.current;

        if (!map || map.getSource(SOURCE)) {
            return;
        }

        map.addSource(SOURCE, {
            type: 'geojson',
            data: toFeatureCollection(shopsRef.current),
            cluster: true,
            clusterRadius: 50,
            clusterMaxZoom: 14,
            promoteId: 'slug',
        });

        map.addLayer({
            id: 'clusters',
            type: 'circle',
            source: SOURCE,
            filter: ['has', 'point_count'],
            paint: {
                'circle-color': PIN_COLOR,
                'circle-opacity': 0.9,
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 2,
                'circle-radius': [
                    'step',
                    ['get', 'point_count'],
                    16,
                    10,
                    20,
                    50,
                    26,
                ],
            },
        });

        map.addLayer({
            id: 'cluster-count',
            type: 'symbol',
            source: SOURCE,
            filter: ['has', 'point_count'],
            layout: {
                'text-field': ['get', 'point_count_abbreviated'],
                'text-size': 12,
                'text-font': ['DIN Pro Medium', 'Arial Unicode MS Bold'],
            },
            paint: { 'text-color': '#ffffff' },
        });

        map.addLayer({
            id: 'shop-points',
            type: 'circle',
            source: SOURCE,
            filter: ['!', ['has', 'point_count']],
            paint: {
                'circle-color': [
                    'case',
                    ['boolean', ['feature-state', 'highlighted'], false],
                    HIGHLIGHT_COLOR,
                    PIN_COLOR,
                ],
                'circle-radius': [
                    'case',
                    ['boolean', ['feature-state', 'highlighted'], false],
                    11,
                    8,
                ],
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 2,
            },
        });

        if (highlightedRef.current) {
            map.setFeatureState(
                { source: SOURCE, id: highlightedRef.current },
                { highlighted: true },
            );
        }
    });

    const fitToShops = useEffectEvent(() => {
        const map = mapRef.current;

        if (
            !map ||
            hasFitted.current ||
            shopsRef.current.length === 0 ||
            !hasSize()
        ) {
            return;
        }

        hasFitted.current = true;
        const bounds = new mapboxgl.LngLatBounds();
        shopsRef.current.forEach((shop) =>
            bounds.extend([shop.longitude, shop.latitude]),
        );
        map.fitBounds(bounds, { padding: 60, maxZoom: 14, duration: 0 });
    });

    useEffect(() => {
        if (!accessToken || !containerRef.current) {
            return;
        }

        const map = new mapboxgl.Map({
            container: containerRef.current,
            accessToken,
            style: styleRef.current,
            center: defaultCenter,
            zoom: 11,
        });
        mapRef.current = map;

        map.addControl(
            new mapboxgl.NavigationControl({ showCompass: false }),
            'bottom-right',
        );
        map.addControl(
            new mapboxgl.GeolocateControl({
                positionOptions: { enableHighAccuracy: true },
                showUserLocation: true,
            }),
            'bottom-right',
        );

        map.on('style.load', () => {
            addShopLayers();
            fitToShops();
        });
        map.on('moveend', () => reportBounds());

        map.on('click', 'clusters', (event: MapMouseEvent) => {
            const feature = event.features?.[0];
            const clusterId = feature?.properties?.cluster_id as
                | number
                | undefined;
            const source = map.getSource<GeoJSONSource>(SOURCE);

            if (!feature || clusterId === undefined || !source) {
                return;
            }

            source.getClusterExpansionZoom(clusterId, (error, zoom) => {
                if (error || zoom === null || zoom === undefined) {
                    return;
                }

                map.easeTo({
                    center: (feature.geometry as GeoJSON.Point).coordinates as [
                        number,
                        number,
                    ],
                    zoom,
                });
            });
        });

        map.on('click', 'shop-points', (event: MapMouseEvent) => {
            const slug = event.features?.[0]?.properties?.slug as
                | string
                | undefined;

            if (slug) {
                openShop(slug);
            }
        });

        ['clusters', 'shop-points'].forEach((layer) => {
            map.on('mouseenter', layer, () => {
                map.getCanvas().style.cursor = 'pointer';
            });
            map.on('mouseleave', layer, () => {
                map.getCanvas().style.cursor = '';
            });
        });

        return () => {
            popupRef.current?.remove();
            map.remove();
            mapRef.current = null;
        };
    }, []);

    useEffect(() => {
        const style = mapStyles[resolvedAppearance];

        if (style !== styleRef.current) {
            styleRef.current = style;
            mapRef.current?.setStyle(style);
        }
    }, [resolvedAppearance]);

    useEffect(() => {
        mapRef.current
            ?.getSource<GeoJSONSource>(SOURCE)
            ?.setData(toFeatureCollection(shops));
    }, [shops]);

    useEffect(() => {
        const map = mapRef.current;
        const previous = highlightedRef.current;
        highlightedRef.current = highlightedSlug;

        if (!map?.getSource(SOURCE)) {
            return;
        }

        if (previous) {
            map.setFeatureState(
                { source: SOURCE, id: previous },
                { highlighted: false },
            );
        }

        if (highlightedSlug) {
            map.setFeatureState(
                { source: SOURCE, id: highlightedSlug },
                { highlighted: true },
            );
        }
    }, [highlightedSlug]);

    // A map created or kept in a hidden container has no size until it is shown again.
    useEffect(() => {
        if (visible && mapRef.current) {
            mapRef.current.resize();

            if (mapRef.current.isStyleLoaded()) {
                fitToShops();
            }
        }
    }, [visible]);

    if (!accessToken) {
        return (
            <div
                className={cn(
                    'flex items-center justify-center bg-muted p-6 text-center text-sm text-muted-foreground',
                    className,
                )}
            >
                The map isn't available right now. You can still browse the
                shops in the list.
            </div>
        );
    }

    return <div ref={containerRef} className={cn('bg-muted', className)} />;
}
