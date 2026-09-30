import { Minus, Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { MAX_QUANTITY } from '@/components/storefront/types';
import type { CartEntry, FormatMoney } from '@/components/storefront/types';
import { Button } from '@/components/ui/button';

/**
 * Lists cart entries. With `onQuantity` the lines are editable steppers; without it they
 * are a read-only summary that can show per-line validation errors from checkout.
 */
export default function CartLines({
    entries,
    money,
    onQuantity,
    errors = {},
}: {
    entries: CartEntry[];
    money: FormatMoney;
    onQuantity?: (variationId: string, quantity: number) => void;
    errors?: Partial<Record<string, string>>;
}) {
    if (entries.length === 0) {
        return (
            <p className="px-4 py-6 text-center text-sm text-muted-foreground">
                Your cart is empty.
            </p>
        );
    }

    return (
        <ul className="divide-y px-4">
            {entries.map((line, index) => {
                const error =
                    errors[`items.${index}.quantity`] ??
                    errors[`items.${index}.product_variation_id`];

                return (
                    <li key={line.variationId} className="grid gap-1 py-3">
                        <div className="flex items-center justify-between gap-3">
                            <div className="min-w-0 text-sm">
                                <p className="truncate font-medium">
                                    {line.product.name}
                                </p>
                                <p className="text-muted-foreground">
                                    {line.product.has_variations &&
                                        `${line.variation.name} · `}
                                    {money(line.variation.price)}
                                </p>
                            </div>
                            {onQuantity ? (
                                <QuantityStepper
                                    quantity={line.quantity}
                                    onChange={(quantity) =>
                                        onQuantity(line.variationId, quantity)
                                    }
                                />
                            ) : (
                                <span className="text-sm">
                                    {line.quantity} ×{' '}
                                    {money(
                                        Number(line.variation.price) *
                                            line.quantity,
                                    )}
                                </span>
                            )}
                        </div>
                        <InputError message={error} />
                    </li>
                );
            })}
        </ul>
    );
}

function QuantityStepper({
    quantity,
    onChange,
}: {
    quantity: number;
    onChange: (quantity: number) => void;
}) {
    return (
        <div className="flex items-center gap-1">
            <Button
                size="icon"
                variant="outline"
                className="size-8"
                aria-label={quantity === 1 ? 'Remove' : 'Decrease quantity'}
                onClick={() => onChange(quantity - 1)}
            >
                {quantity === 1 ? (
                    <Trash2 className="size-3.5" />
                ) : (
                    <Minus className="size-3.5" />
                )}
            </Button>
            <span className="w-8 text-center text-sm tabular-nums">
                {quantity}
            </span>
            <Button
                size="icon"
                variant="outline"
                className="size-8"
                aria-label="Increase quantity"
                disabled={quantity >= MAX_QUANTITY}
                onClick={() => onChange(quantity + 1)}
            >
                <Plus className="size-3.5" />
            </Button>
        </div>
    );
}
