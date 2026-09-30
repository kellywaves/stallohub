import { Head } from '@inertiajs/react';
import { List, Map as MapIcon, MapPin, Search, Store } from 'lucide-react';
import { lazy, Suspense, useState } from 'react';
import type { ReactNode } from 'react';
import { isWithinBounds } from '@/components/shops/types';
import type { MapBounds, Shop } from '@/components/shops/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

// Mapbox is large, so it is only downloaded once this page renders.
const ShopsMap = lazy(() => import('@/components/shops/shops-map'));

interface Props {
    shops: Shop[];
    types: Array<{ value: string; label: string }>;
}

export default function Shops({ shops, types }: Props) {
    const [query, setQuery] = useState('');
    const [type, setType] = useState<string | null>(null);
    const [bounds, setBounds] = useState<MapBounds | null>(null);
    const [followMap, setFollowMap] = useState(true);
    const [highlighted, setHighlighted] = useState<string | null>(null);
    const [mobileView, setMobileView] = useState<'list' | 'map'>('list');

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
    const hiddenByMap = matching.length - listed.length;
    const usedTypes = types.filter((option) =>
        shops.some((shop) => shop.type === option.value),
    );

    return (
        <>
            <Head title="Shops near you" />

            <div className="flex h-svh flex-col bg-background">
                <header className="grid gap-3 border-b px-4 py-3">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="flex items-center gap-2 text-lg font-semibold">
                            <Store className="size-5" />
                            Shops near you
                        </h1>
                        <div className="relative min-w-0 flex-1 sm:max-w-sm">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={query}
                                onChange={(event) =>
                                    setQuery(event.target.value)
                                }
                                placeholder="Search shops or cities"
                                className="pl-9"
                                aria-label="Search shops or cities"
                            />
                        </div>
                    </div>
                    {usedTypes.length > 1 && (
                        <div className="-mx-4 flex gap-2 overflow-x-auto px-4">
                            <Chip
                                active={type === null}
                                onClick={() => setType(null)}
                            >
                                All shops
                            </Chip>
                            {usedTypes.map((option) => (
                                <Chip
                                    key={option.value}
                                    active={type === option.value}
                                    onClick={() => setType(option.value)}
                                >
                                    {option.label}
                                </Chip>
                            ))}
                        </div>
                    )}
                </header>

                <div className="relative flex min-h-0 flex-1">
                    <div
                        className={cn(
                            'min-h-0 lg:block lg:w-3/5',
                            mobileView === 'map'
                                ? 'absolute inset-0 lg:static'
                                : 'hidden',
                        )}
                    >
                        <Suspense
                            fallback={
                                <div className="size-full animate-pulse bg-muted" />
                            }
                        >
                            <ShopsMap
                                shops={matching}
                                highlightedSlug={highlighted}
                                onBoundsChange={setBounds}
                                visible={mobileView === 'map'}
                                className="size-full"
                            />
                        </Suspense>
                    </div>

                    <section
                        className={cn(
                            'min-h-0 flex-1 overflow-y-auto p-4 lg:block lg:w-2/5 lg:flex-none',
                            mobileView === 'map' && 'hidden',
                        )}
                        aria-label="Shops"
                    >
                        <div className="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                            <p className="text-sm font-medium">
                                {listed.length}{' '}
                                {listed.length === 1 ? 'shop' : 'shops'}
                                {followMap && bounds && ' in this map area'}
                            </p>
                            {followMap && hiddenByMap > 0 ? (
                                <Button
                                    variant="link"
                                    size="sm"
                                    className="h-auto px-0"
                                    onClick={() => setFollowMap(false)}
                                >
                                    Show all {matching.length}
                                </Button>
                            ) : (
                                !followMap && (
                                    <Button
                                        variant="link"
                                        size="sm"
                                        className="h-auto px-0"
                                        onClick={() => setFollowMap(true)}
                                    >
                                        Only show shops in the map area
                                    </Button>
                                )
                            )}
                        </div>

                        {listed.length === 0 ? (
                            <p className="rounded-xl border p-8 text-center text-sm text-muted-foreground">
                                {shops.length === 0
                                    ? 'No shops are listed yet. Check back soon.'
                                    : 'No shops match. Try another search or zoom out on the map.'}
                            </p>
                        ) : (
                            <ul className="grid gap-4 sm:grid-cols-2">
                                {listed.map((shop) => (
                                    <ShopCard
                                        key={shop.slug}
                                        shop={shop}
                                        onHover={setHighlighted}
                                    />
                                ))}
                            </ul>
                        )}
                    </section>

                    <Button
                        className="absolute bottom-6 left-1/2 z-10 -translate-x-1/2 rounded-full shadow-lg lg:hidden"
                        onClick={() =>
                            setMobileView((view) =>
                                view === 'list' ? 'map' : 'list',
                            )
                        }
                    >
                        {mobileView === 'list' ? (
                            <>
                                <MapIcon className="mr-2 size-4" />
                                Map
                            </>
                        ) : (
                            <>
                                <List className="mr-2 size-4" />
                                List
                            </>
                        )}
                    </Button>
                </div>
            </div>
        </>
    );
}

function Chip({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={cn(
                'shrink-0 rounded-full border px-3 py-1.5 text-sm whitespace-nowrap',
                active
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'text-muted-foreground hover:bg-muted',
            )}
        >
            {children}
        </button>
    );
}

function ShopCard({
    shop,
    onHover,
}: {
    shop: Shop;
    onHover: (slug: string | null) => void;
}) {
    return (
        <li
            className="group overflow-hidden rounded-xl border bg-card shadow-xs transition hover:shadow-md"
            onMouseEnter={() => onHover(shop.slug)}
            onMouseLeave={() => onHover(null)}
        >
            <a href={shop.store_url} className="flex h-full flex-col">
                <div className="relative">
                    <div className="aspect-[3/1] bg-muted">
                        {shop.cover_url && (
                            <img
                                src={shop.cover_url}
                                alt=""
                                loading="lazy"
                                className="size-full object-cover"
                            />
                        )}
                    </div>
                    <div className="absolute -bottom-6 left-3 flex size-12 items-center justify-center overflow-hidden rounded-lg border-2 border-background bg-background shadow-sm">
                        {shop.logo_url ? (
                            <img
                                src={shop.logo_url}
                                alt=""
                                loading="lazy"
                                className="size-full object-contain"
                            />
                        ) : (
                            <Store className="size-5 text-muted-foreground" />
                        )}
                    </div>
                </div>
                <div className="flex flex-1 flex-col gap-1 p-3 pt-8">
                    <p className="font-semibold group-hover:underline">
                        {shop.name}
                    </p>
                    <p className="flex items-center gap-1 text-xs text-muted-foreground">
                        {shop.type_label}
                        {shop.type_label && shop.city && ' · '}
                        {shop.city && (
                            <>
                                <MapPin className="size-3" />
                                {shop.city}
                            </>
                        )}
                    </p>
                    {shop.description && (
                        <p className="line-clamp-2 text-sm text-muted-foreground">
                            {shop.description}
                        </p>
                    )}
                    <span className="mt-auto pt-2 text-sm font-medium text-primary">
                        Visit store →
                    </span>
                </div>
            </a>
        </li>
    );
}
