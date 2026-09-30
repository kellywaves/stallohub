import { MapPin, ShoppingBag } from 'lucide-react';
import { useState } from 'react';
import type { Business } from '@/components/storefront/types';
import { cn } from '@/lib/utils';

/** Descriptions longer than this start collapsed behind a "More" toggle. */
const LONG_DESCRIPTION = 160;

/**
 * The top of a business's store: cover banner, logo overlapping its bottom edge, and the name
 * and description underneath so text never sits on the image at any screen width.
 */
export default function StoreHeader({ business }: { business: Business }) {
    const {
        name,
        description,
        city,
        logo_url: logoUrl,
        cover_url: coverUrl,
    } = business;
    const [expanded, setExpanded] = useState(false);
    const isLong = (description?.length ?? 0) > LONG_DESCRIPTION;

    return (
        <header className="overflow-hidden rounded-xl border bg-background">
            {coverUrl ? (
                <img
                    src={coverUrl}
                    alt=""
                    className="aspect-[3/1] w-full object-cover sm:aspect-[4/1]"
                />
            ) : (
                <div
                    className="h-16 bg-gradient-to-r from-primary/80 to-primary/40 sm:h-20"
                    aria-hidden
                />
            )}

            <div className="px-4 pb-4 sm:px-5 sm:pb-5">
                <div className="relative -mt-10 flex size-20 items-center justify-center overflow-hidden rounded-xl border-4 border-background bg-background shadow-sm sm:-mt-12 sm:size-24">
                    {logoUrl ? (
                        <img
                            src={logoUrl}
                            alt={`${name} logo`}
                            className="size-full object-cover"
                        />
                    ) : (
                        <ShoppingBag className="size-7 text-muted-foreground" />
                    )}
                </div>

                <h1 className="mt-3 text-lg font-semibold break-words sm:text-2xl">
                    {name}
                </h1>

                {city && (
                    <p className="mt-1 flex flex-wrap items-center gap-1 text-sm text-muted-foreground">
                        <MapPin className="size-3.5 shrink-0" />
                        {city}
                    </p>
                )}

                {description && (
                    <div className="mt-2 text-sm text-muted-foreground">
                        <p
                            className={cn(
                                'break-words whitespace-pre-line',
                                isLong && !expanded && 'line-clamp-3',
                            )}
                        >
                            {description}
                        </p>
                        {isLong && (
                            <button
                                type="button"
                                onClick={() => setExpanded((value) => !value)}
                                className="mt-1 font-medium text-primary underline-offset-4 hover:underline"
                            >
                                {expanded ? 'Less' : 'More'}
                            </button>
                        )}
                    </div>
                )}
            </div>
        </header>
    );
}
