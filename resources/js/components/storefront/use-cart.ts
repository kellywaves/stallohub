import { useEffect, useMemo, useState } from 'react';
import { MAX_QUANTITY } from '@/components/storefront/types';
import type {
    CartEntry,
    CartLine,
    Product,
    Variation,
} from '@/components/storefront/types';

/**
 * The cart lives in the shopper's browser only, per store, so a refresh or a detour to
 * Instagram doesn't empty it. Storage can be unavailable (private mode), so it is best effort.
 */
export function useCart(slug: string, products: Product[]) {
    const key = `stallohub:cart:${slug}`;
    const [lines, setLines] = useState<CartLine[]>(() => {
        try {
            const saved = window.localStorage.getItem(key);

            return saved ? (JSON.parse(saved) as CartLine[]) : [];
        } catch {
            return [];
        }
    });

    useEffect(() => {
        try {
            window.localStorage.setItem(key, JSON.stringify(lines));
        } catch {
            // Storage is optional.
        }
    }, [key, lines]);

    const variationIndex = useMemo(() => {
        const index = new Map<
            string,
            { product: Product; variation: Variation }
        >();

        products.forEach((product) =>
            product.variations.forEach((variation) =>
                index.set(variation.id, { product, variation }),
            ),
        );

        return index;
    }, [products]);

    // Lines for options no longer on sale drop out of the cart.
    const entries: CartEntry[] = lines.flatMap((line) => {
        const found = variationIndex.get(line.variationId);

        return found ? [{ ...line, ...found }] : [];
    });

    const itemCount = entries.reduce((sum, line) => sum + line.quantity, 0);
    const subtotal = entries.reduce(
        (sum, line) => sum + Number(line.variation.price) * line.quantity,
        0,
    );

    const setQuantity = (variationId: string, quantity: number) =>
        setLines((current) => {
            const clamped = Math.min(Math.max(quantity, 0), MAX_QUANTITY);
            const others = current.filter(
                (line) => line.variationId !== variationId,
            );

            if (clamped === 0) {
                return others;
            }

            const index = current.findIndex(
                (line) => line.variationId === variationId,
            );
            const next = { variationId, quantity: clamped };

            return index === -1
                ? [...current, next]
                : current.map((line, i) => (i === index ? next : line));
        });

    const add = (variationId: string) =>
        setQuantity(
            variationId,
            (lines.find((line) => line.variationId === variationId)?.quantity ??
                0) + 1,
        );

    return {
        entries,
        itemCount,
        subtotal,
        setQuantity,
        add,
        clear: () => setLines([]),
    };
}
