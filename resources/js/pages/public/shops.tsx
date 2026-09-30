import { Head } from '@inertiajs/react';
import { lazy, Suspense, useState } from 'react';
import MapListToggle from '@/components/shops/map-list-toggle';
import type { MobileView } from '@/components/shops/map-list-toggle';
import ShopsHeader from '@/components/shops/shops-header';
import ShopsList from '@/components/shops/shops-list';
import { isWithinBounds } from '@/components/shops/types';
import type { MapBounds, Shop, ShopTypeOption } from '@/components/shops/types';
import { useIsClient } from '@/hooks/use-is-client';
import { cn } from '@/lib/utils';

// Mapbox is large and browser-only, so it is downloaded once the page runs in the browser.
const ShopsMap = lazy(() => import('@/components/shops/shops-map'));

const mapPlaceholder = <div className="size-full animate-pulse bg-muted" />;

interface Props {
    shops: Shop[];
    types: ShopTypeOption[];
}

export default function Shops({ shops, types }: Props) {
    const isClient = useIsClient();
    const [query, setQuery] = useState('');
    const [type, setType] = useState<string | null>(null);
    const [bounds, setBounds] = useState<MapBounds | null>(null);
    const [followMap, setFollowMap] = useState(true);
    const [highlighted, setHighlighted] = useState<string | null>(null);
    const [mobileView, setMobileView] = useState<MobileView>('list');

    const search = query.trim().toLowerCase();
    const matching = shops.filter(
        (shop) =>
            (type === null || shop.type === type) &&
            (search === '' ||
                shop.name.toLowerCase().includes(search) ||
                (shop.city ?? '').toLowerCase().includes(search)),
    );
    const listed =
        followMap && bounds
            ? matching.filter((shop) => isWithinBounds(shop, bounds))
            : matching;
    const usedTypes = types.filter((option) =>
        shops.some((shop) => shop.type === option.value),
    );

    return (
        <>
            <Head title="Shops near you" />

            <div className="flex h-svh flex-col bg-background">
                <ShopsHeader
                    query={query}
                    onQueryChange={setQuery}
                    types={usedTypes}
                    type={type}
                    onTypeChange={setType}
                />

                <div className="relative flex min-h-0 flex-1">
                    <div
                        className={cn(
                            'min-h-0 lg:block lg:w-3/5',
                            mobileView === 'map'
                                ? 'absolute inset-0 lg:static'
                                : 'hidden',
                        )}
                    >
                        <Suspense fallback={mapPlaceholder}>
                            {isClient ? (
                                <ShopsMap
                                    shops={matching}
                                    highlightedSlug={highlighted}
                                    onBoundsChange={setBounds}
                                    visible={mobileView === 'map'}
                                    className="size-full"
                                />
                            ) : (
                                mapPlaceholder
                            )}
                        </Suspense>
                    </div>

                    <ShopsList
                        listed={listed}
                        matchingCount={matching.length}
                        hasShops={shops.length > 0}
                        followMap={followMap}
                        inMapArea={followMap && bounds !== null}
                        onFollowMapChange={setFollowMap}
                        onHover={setHighlighted}
                        className={cn(
                            'flex-1 lg:block lg:w-2/5 lg:flex-none',
                            mobileView === 'map' && 'hidden',
                        )}
                    />

                    <MapListToggle
                        view={mobileView}
                        onToggle={() =>
                            setMobileView((view) =>
                                view === 'list' ? 'map' : 'list',
                            )
                        }
                    />
                </div>
            </div>
        </>
    );
}
