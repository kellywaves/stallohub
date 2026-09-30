import mapboxgl from 'mapbox-gl';
import 'mapbox-gl/dist/mapbox-gl.css';
import { useEffect, useEffectEvent, useRef } from 'react';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import { shopPopupContent } from './shop-popup';
import {
    addShopLayers,
    bindShopLayerEvents,
    fitMapToShops,
    hasShopLayers,
    setShopHighlighted,
    setShopsData,
} from './shops-map-layers';
import type { MapBounds, Shop } from './types';

const accessToken: string = import.meta.env.VITE_MAPBOX_ACCESS_TOKEN ?? '';

/** Accra, as [longitude, latitude]; only used when there are no shops to fit. */
const defaultCenter: [number, number] = [-0.187, 5.6037];

const mapStyles = {
    light: 'mapbox://styles/mapbox/streets-v12',
    dark: 'mapbox://styles/mapbox/dark-v11',
} as const;

interface ShopsMapProps {
    shops: Shop[];
    highlightedSlug: string | null;
    onBoundsChange: (bounds: MapBounds) => void;
    visible?: boolean;
    className?: string;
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
            .setDOMContent(shopPopupContent(shop))
            .addTo(map);
    });

    const addLayers = useEffectEvent(() => {
        if (mapRef.current) {
            addShopLayers(
                mapRef.current,
                shopsRef.current,
                highlightedRef.current,
            );
        }
    });

    /** Fits the shops into view once, the first time the map has a size. */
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
        fitMapToShops(map, shopsRef.current);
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
            addLayers();
            fitToShops();
        });
        map.on('moveend', () => reportBounds());
        bindShopLayerEvents(map, (slug) => openShop(slug));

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
        if (mapRef.current) {
            setShopsData(mapRef.current, shops);
        }
    }, [shops]);

    useEffect(() => {
        const map = mapRef.current;
        const previous = highlightedRef.current;
        highlightedRef.current = highlightedSlug;

        if (!map || !hasShopLayers(map)) {
            return;
        }

        if (previous) {
            setShopHighlighted(map, previous, false);
        }

        if (highlightedSlug) {
            setShopHighlighted(map, highlightedSlug, true);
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
