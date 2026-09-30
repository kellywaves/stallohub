import ShopCard from '@/components/shops/shop-card';
import type { Shop } from '@/components/shops/types';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

/**
 * The shop results beside the map. While `followMap` is on, only shops inside the
 * current map area are passed in as `listed`; `matchingCount` is the total before that.
 */
export default function ShopsList({
    listed,
    matchingCount,
    hasShops,
    followMap,
    inMapArea,
    onFollowMapChange,
    onHover,
    className,
}: {
    listed: Shop[];
    matchingCount: number;
    hasShops: boolean;
    followMap: boolean;
    inMapArea: boolean;
    onFollowMapChange: (followMap: boolean) => void;
    onHover: (slug: string | null) => void;
    className?: string;
}) {
    const hiddenByMap = matchingCount - listed.length;

    return (
        <section
            className={cn('min-h-0 overflow-y-auto p-4', className)}
            aria-label="Shops"
        >
            <div className="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                <p className="text-sm font-medium">
                    {listed.length} {listed.length === 1 ? 'shop' : 'shops'}
                    {inMapArea && ' in this map area'}
                </p>
                {followMap && hiddenByMap > 0 ? (
                    <Button
                        variant="link"
                        size="sm"
                        className="h-auto px-0"
                        onClick={() => onFollowMapChange(false)}
                    >
                        Show all {matchingCount}
                    </Button>
                ) : (
                    !followMap && (
                        <Button
                            variant="link"
                            size="sm"
                            className="h-auto px-0"
                            onClick={() => onFollowMapChange(true)}
                        >
                            Only show shops in the map area
                        </Button>
                    )
                )}
            </div>

            {listed.length === 0 ? (
                <p className="rounded-xl border p-8 text-center text-sm text-muted-foreground">
                    {hasShops
                        ? 'No shops match. Try another search or zoom out on the map.'
                        : 'No shops are listed yet. Check back soon.'}
                </p>
            ) : (
                <ul className="grid gap-4 sm:grid-cols-2">
                    {listed.map((shop) => (
                        <ShopCard
                            key={shop.slug}
                            shop={shop}
                            onHover={onHover}
                        />
                    ))}
                </ul>
            )}
        </section>
    );
}
