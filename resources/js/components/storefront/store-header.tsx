import { ShoppingBag } from 'lucide-react';
import type { Business } from '@/components/storefront/types';
import { cn } from '@/lib/utils';

export default function StoreHeader({ business }: { business: Business }) {
    return (
        <>
            {business.cover_url && (
                <img
                    src={business.cover_url}
                    alt=""
                    className="-mb-12 aspect-[3/1] w-full rounded-xl border object-cover"
                />
            )}

            <header
                className={cn(
                    'flex items-center gap-3',
                    business.cover_url && 'items-end px-3',
                )}
            >
                <div
                    className={cn(
                        'flex shrink-0 items-center justify-center overflow-hidden rounded-xl border bg-background',
                        business.cover_url
                            ? 'size-20 border-4 border-background shadow-sm'
                            : 'size-14',
                    )}
                >
                    {business.logo_url ? (
                        <img
                            src={business.logo_url}
                            alt=""
                            className="size-full object-cover"
                        />
                    ) : (
                        <ShoppingBag className="size-6 text-muted-foreground" />
                    )}
                </div>
                <div className="min-w-0">
                    <h1 className="truncate text-lg font-semibold">
                        {business.name}
                    </h1>
                    {(business.description || business.city) && (
                        <p className="line-clamp-2 text-sm text-muted-foreground">
                            {business.description ?? business.city}
                        </p>
                    )}
                </div>
            </header>
        </>
    );
}
