import { Link } from '@inertiajs/react';
import { ChevronRight, ImageIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import ProductStockBadge from '@/components/products/product-stock-badge';
import type { ProductListItem } from '@/components/products/types';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { edit as productsEdit } from '@/routes/products';

/**
 * One product in the phone list. The whole card opens the product for editing when the user may
 * edit; otherwise it is read-only.
 */
export default function ProductListCard({
    product,
    money,
    canEdit,
}: {
    product: ProductListItem;
    money: (amount: string) => string;
    canEdit: boolean;
}) {
    const content: ReactNode = (
        <>
            <div className="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-muted">
                {product.cover_url ? (
                    <img
                        src={product.cover_url}
                        alt=""
                        loading="lazy"
                        className="size-full object-cover"
                    />
                ) : (
                    <ImageIcon className="size-5 text-muted-foreground" />
                )}
            </div>
            <div className="grid min-w-0 flex-1 gap-1">
                <div className="flex min-w-0 flex-col gap-0.5 sm:flex-row sm:items-baseline sm:justify-between sm:gap-3">
                    <p className="line-clamp-2 break-words font-medium sm:truncate">
                        {product.name}
                    </p>
                    <p className="max-w-full break-words text-sm font-semibold leading-tight tabular-nums sm:shrink-0 sm:whitespace-nowrap">
                        {money(product.price)}
                    </p>
                </div>
                <p className="truncate text-xs text-muted-foreground">
                    {product.category}
                    {product.has_variations &&
                        ` · ${product.variations_count} options`}
                </p>
                <div className="flex flex-wrap items-center gap-1">
                    <ProductStockBadge product={product} />
                    {!product.status && <Badge variant="outline">Hidden</Badge>}
                </div>
            </div>
            {canEdit && (
                <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
            )}
        </>
    );

    const className = 'flex items-center gap-3 rounded-xl border bg-card p-3';

    if (!canEdit) {
        return <div className={className}>{content}</div>;
    }

    return (
        <Link
            href={productsEdit(product.id)}
            prefetch
            className={cn(className, 'active:bg-muted')}
        >
            {content}
        </Link>
    );
}
