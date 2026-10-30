import { Link } from '@inertiajs/react';
import { MapPin } from 'lucide-react';
import { ShopCover, ShopLogo } from '@/components/shop-branding';
import type { Shop } from '@/components/shops/types';

export default function ShopCard({
    shop,
    onHover,
}: {
    shop: Shop;
    onHover: (slug: string | null) => void;
}) {
    return (
        <li
            className="group overflow-hidden border bg-card shadow-xs transition hover:shadow-md"
            onMouseEnter={() => onHover(shop.slug)}
            onMouseLeave={() => onHover(null)}
        >
            <Link href={shop.store_url} className="flex h-full flex-col">
                <div className="relative">
                    <ShopCover
                        url={shop.cover_url}
                        loading="lazy"
                        className="aspect-[3/1] w-full bg-muted"
                    />
                    <div className="absolute -bottom-6 left-3 flex size-12 items-center justify-center overflow-hidden rounded-lg border-2 border-background bg-background shadow-sm">
                        <ShopLogo url={shop.logo_url} loading="lazy" />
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
            </Link>
        </li>
    );
}
