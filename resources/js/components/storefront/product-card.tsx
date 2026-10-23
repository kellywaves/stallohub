import { ImageOff } from 'lucide-react';
import type { FormatMoney, Product } from '@/components/storefront/types';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

export default function ProductCard({
    product,
    money,
    onAdd,
    className,
}: {
    product: Product;
    money: FormatMoney;
    onAdd: () => void;
    className?: string;
}) {
    const prices = product.variations.map((variation) =>
        Number(variation.price),
    );
    const from = Math.min(...prices);
    const hasRange = new Set(prices).size > 1;

    return (
        <li
            className={cn(
                'flex flex-col overflow-hidden border bg-background',
                className,
            )}
        >
            <div className="flex aspect-square items-center justify-center bg-muted">
                {product.cover_url ? (
                    <img
                        src={product.cover_url}
                        alt={product.name}
                        loading="lazy"
                        className="size-full object-cover"
                    />
                ) : (
                    <ImageOff className="size-6 text-muted-foreground" />
                )}
            </div>
            <div className="flex flex-1 flex-col gap-2 p-3">
                <div className="flex-1">
                    <p className="line-clamp-2 text-sm font-medium">
                        {product.name}
                    </p>
                    <p className="text-sm">
                        {hasRange && (
                            <span className="text-muted-foreground">From </span>
                        )}
                        <span className="font-semibold">{money(from)}</span>
                        {!hasRange &&
                            product.compare_at_price &&
                            Number(product.compare_at_price) > from && (
                                <span className="ml-1.5 text-xs text-muted-foreground line-through">
                                    {money(product.compare_at_price)}
                                </span>
                            )}
                    </p>
                </div>
                <Button
                    size="sm"
                    variant={product.in_stock ? 'default' : 'outline'}
                    disabled={!product.in_stock}
                    onClick={onAdd}
                >
                    {product.in_stock
                        ? product.has_variations
                            ? 'Choose'
                            : 'Add to cart'
                        : 'Sold out'}
                </Button>
            </div>
        </li>
    );
}
