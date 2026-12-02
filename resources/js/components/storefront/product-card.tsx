import { Eye, ImageOff } from 'lucide-react';
import { useState } from 'react';
import type { FormatMoney, Product } from '@/components/storefront/types';
import { Button } from '@/components/ui/button';
import { ScrollArea } from '@/components/ui/scroll-area';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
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
    const [viewing, setViewing] = useState(false);

    const prices = product.variations.map((variation) =>
        Number(variation.price),
    );
    const from = Math.min(...prices);
    const hasRange = new Set(prices).size > 1;

    const price = (
        <p className="text-sm">
            {hasRange && <span className="text-muted-foreground">From </span>}
            <span className="font-semibold">{money(from)}</span>
            {!hasRange &&
                product.compare_at_price &&
                Number(product.compare_at_price) > from && (
                    <span className="ml-1.5 text-xs text-muted-foreground line-through">
                        {money(product.compare_at_price)}
                    </span>
                )}
        </p>
    );

    const addButton = (onClick: () => void, size?: 'sm') => (
        <Button
            size={size}
            variant={product.in_stock ? 'default' : 'outline'}
            disabled={!product.in_stock}
            onClick={onClick}
        >
            {product.in_stock
                ? product.has_variations
                    ? 'Choose'
                    : 'Add to cart'
                : 'Sold out'}
        </Button>
    );

    return (
        <li
            className={cn(
                'flex flex-col overflow-hidden border bg-background',
                className,
            )}
        >
            <button
                type="button"
                onClick={() => setViewing(true)}
                aria-label={`View ${product.name}`}
                className="group relative flex aspect-square items-center justify-center bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <ProductImage product={product} lazy />
                <span
                    aria-hidden
                    className="absolute top-2 right-2 flex size-8 items-center justify-center bg-background/90 text-foreground shadow-sm transition-opacity sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-visible:opacity-100"
                >
                    <Eye className="size-4" />
                </span>
            </button>
            <div className="flex flex-1 flex-col gap-2 p-3">
                <div className="flex-1">
                    <button
                        type="button"
                        onClick={() => setViewing(true)}
                        className="line-clamp-2 text-left text-sm font-medium hover:underline"
                    >
                        {product.name}
                    </button>
                    {price}
                </div>
                {addButton(onAdd, 'sm')}
            </div>

            <Sheet open={viewing} onOpenChange={setViewing}>
                <SheetContent side="bottom">
                    {/* Cap the viewport, not the root: Radix only scrolls a viewport with a definite height. */}
                    <ScrollArea className="**:data-[slot=scroll-area-viewport]:max-h-[75svh]">
                        <div className="mx-auto w-full max-w-lg">
                            <div className="flex aspect-[4/3] items-center justify-center bg-muted">
                                <ProductImage product={product} />
                            </div>
                            <SheetHeader>
                                <SheetTitle>{product.name}</SheetTitle>
                                {price}
                                <SheetDescription className="whitespace-pre-line">
                                    {product.description ??
                                        'No description yet.'}
                                </SheetDescription>
                            </SheetHeader>
                            {product.has_variations && (
                                <ul className="grid gap-1 px-8 pb-6 text-sm">
                                    {product.variations.map((variation) => (
                                        <li
                                            key={variation.id}
                                            className="flex justify-between border-b py-1.5 last:border-b-0"
                                        >
                                            <span>{variation.name}</span>
                                            <span
                                                className={cn(
                                                    !variation.in_stock &&
                                                        'text-muted-foreground',
                                                )}
                                            >
                                                {variation.in_stock
                                                    ? money(variation.price)
                                                    : 'Sold out'}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </ScrollArea>
                    <SheetFooter className="mx-auto w-full max-w-lg border-t px-8 py-4">
                        {addButton(() => {
                            // Close first so the variation sheet never stacks on this one.
                            setViewing(false);
                            onAdd();
                        })}
                    </SheetFooter>
                </SheetContent>
            </Sheet>
        </li>
    );
}

function ProductImage({
    product,
    lazy = false,
}: {
    product: Product;
    lazy?: boolean;
}) {
    return product.cover_url ? (
        <img
            src={product.cover_url}
            alt={product.name}
            loading={lazy ? 'lazy' : undefined}
            className="size-full object-cover"
        />
    ) : (
        <ImageOff className="size-6 text-muted-foreground" />
    );
}
