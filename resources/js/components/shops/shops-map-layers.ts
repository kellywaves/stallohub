import mapboxgl from 'mapbox-gl';
import type { GeoJSONSource, MapMouseEvent } from 'mapbox-gl';
import type { Shop } from './types';

const SOURCE = 'shops';
const CLUSTERS = 'clusters';
const CLUSTER_COUNT = 'cluster-count';
const SHOP_POINTS = 'shop-points';
const PIN_COLOR = '#7c3aed';
const HIGHLIGHT_COLOR = '#f59e0b';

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
 * Adds the shop pins and their clusters. A style change wipes sources and layers, so this runs
 * on every style load and does nothing when they are already there.
 */
export function addShopLayers(
    map: mapboxgl.Map,
    shops: Shop[],
    highlightedSlug: string | null,
): void {
    if (map.getSource(SOURCE)) {
        return;
    }

    map.addSource(SOURCE, {
        type: 'geojson',
        data: toFeatureCollection(shops),
        cluster: true,
        clusterRadius: 50,
        clusterMaxZoom: 14,
        promoteId: 'slug',
    });

    map.addLayer({
        id: CLUSTERS,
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
        id: CLUSTER_COUNT,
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
        id: SHOP_POINTS,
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

    if (highlightedSlug) {
        setShopHighlighted(map, highlightedSlug, true);
    }
}

export function hasShopLayers(map: mapboxgl.Map): boolean {
    return map.getSource(SOURCE) !== undefined;
}

export function setShopsData(map: mapboxgl.Map, shops: Shop[]): void {
    map.getSource<GeoJSONSource>(SOURCE)?.setData(toFeatureCollection(shops));
}

export function setShopHighlighted(
    map: mapboxgl.Map,
    slug: string,
    highlighted: boolean,
): void {
    map.setFeatureState({ source: SOURCE, id: slug }, { highlighted });
}

/**
 * Tapping a cluster zooms in until it splits; tapping a pin hands its slug to `onShopClick`.
 * Both show a pointer cursor on hover.
 */
export function bindShopLayerEvents(
    map: mapboxgl.Map,
    onShopClick: (slug: string) => void,
): void {
    map.on('click', CLUSTERS, (event: MapMouseEvent) => {
        const feature = event.features?.[0];
        const clusterId = feature?.properties?.cluster_id as number | undefined;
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

    map.on('click', SHOP_POINTS, (event: MapMouseEvent) => {
        const slug = event.features?.[0]?.properties?.slug as
            | string
            | undefined;

        if (slug) {
            onShopClick(slug);
        }
    });

    [CLUSTERS, SHOP_POINTS].forEach((layer) => {
        map.on('mouseenter', layer, () => {
            map.getCanvas().style.cursor = 'pointer';
        });
        map.on('mouseleave', layer, () => {
            map.getCanvas().style.cursor = '';
        });
    });
}

export function fitMapToShops(map: mapboxgl.Map, shops: Shop[]): void {
    const bounds = new mapboxgl.LngLatBounds();
    shops.forEach((shop) => bounds.extend([shop.longitude, shop.latitude]));
    map.fitBounds(bounds, { padding: 60, maxZoom: 14, duration: 0 });
}
